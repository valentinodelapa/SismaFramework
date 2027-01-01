<?php

/*
 * The MIT License
 *
 * Copyright (c) 2026-present Valentino de Lapa.
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

namespace SismaFramework\Tests\Orm\Adapters;

use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Orm\Adapters\AdapterSqlite;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\Enumerations\AdapterType;
use SismaFramework\Orm\Enumerations\AggregationFunction;
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Enumerations\Condition;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\Enumerations\JoinType;
use SismaFramework\Orm\Enumerations\JsonValueType;
use SismaFramework\Orm\Enumerations\Keyword;
use SismaFramework\Orm\Enumerations\LogicalOperator;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\Enumerations\Statement;
use SismaFramework\Orm\Enumerations\TextSearchMode;
use SismaFramework\Orm\Exceptions\AdapterException;
use SismaFramework\Orm\Exceptions\NotSupportedException;
use SismaFramework\Orm\HelperClasses\Query;
use SismaFramework\Orm\ResultSets\ResultSetSqlite;
use SismaFramework\TestsApplication\Entities\SelfReferencedSample;

/**
 * @author Valentino de Lapa
 */
class AdapterSqliteTest extends TestCase
{

    private Config $configStub;
    private \PDO $connectionMock;

    #[\Override]
    public function setUp(): void
    {
        $logDirectoryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('log_', true) . DIRECTORY_SEPARATOR;
        $this->configStub = $this->createStub(Config::class);
        $this->configStub->method('__get')
                ->willReturnMap([
                    ['defaultAdapterType', AdapterType::sqlite],
                    ['defaultPrimaryKeyPropertyName', 'id'],
                    ['developmentEnvironment', false],
                    ['logDevelopmentMaxRow', 100],
                    ['logDirectoryPath', $logDirectoryPath],
                    ['logPath', $logDirectoryPath . 'log.txt'],
                    ['logProductionMaxRow', 2],
                    ['logVerboseActive', true],
                    ['ormCache', true],
        ]);
        Config::setInstance($this->configStub);
        $baseAdapterMock = $this->createStub(BaseAdapter::class);
        BaseAdapter::setDefault($baseAdapterMock);
        $this->connectionMock = $this->createStub(\PDO::class);
        AdapterSqlite::setConnection($this->connectionMock);
    }

    #[\Override]
    public function tearDown(): void
    {
        AdapterSqlite::setConnection(null);
    }

    private function createInMemoryAdapter(): AdapterSqlite
    {
        AdapterSqlite::setConnection(null);
        return new AdapterSqlite(['database' => ':memory:']);
    }

    public function testAdapterType()
    {
        $this->assertSame(AdapterSqlite::class, AdapterType::sqlite->getAdapterClass());
        $adapter = new AdapterSqlite();
        $property = new \ReflectionProperty(BaseAdapter::class, 'adapterType');
        $property->setAccessible(true);
        $this->assertEquals(AdapterType::sqlite, $property->getValue($adapter));
    }

    public function testEscapeIdentifier()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('*', $adapter->escapeIdentifier("*"));
        $this->assertEquals('1', $adapter->escapeIdentifier("1"));
        $this->assertEquals('1.1', $adapter->escapeIdentifier("1.1"));
        $this->assertEquals('"Table"."column_name"', $adapter->escapeIdentifier("T-a#b@le.c#ol(umn_name"));
        $this->assertEquals('"Tabl4e"."co8lumn_name2"', $adapter->escapeIdentifier("T-a#b@l4e.c#o8l(umn_name2"));
    }

    public function testEscapeTable()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('"table_name"', $adapter->escapeTable("tableName"));
        $this->assertEquals('"table_name"', $adapter->escapeTable("table#Name"));
        $this->assertEquals('"oauth2_client"', $adapter->escapeTable("Oauth2Client"));
    }

    public function testEscapeOrderIndexing()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals("ASC", $adapter->escapeOrderIndexing(Indexing::asc));
        $this->assertEquals("DESC", $adapter->escapeOrderIndexing(Indexing::desc));
        $this->assertEmpty($adapter->escapeOrderIndexing("B"));
        $this->assertEmpty($adapter->escapeOrderIndexing());
    }

    public function testEscapeColumns()
    {
        $adapter = new AdapterSqlite();
        $escapedColumns = $adapter->escapeColumns(['columnName', 'tableName.column#Name']);
        $this->assertIsArray($escapedColumns);
        $this->assertEquals('"column_name"', $escapedColumns[0]);
        $this->assertEquals('"table_name"."column_name"', $escapedColumns[1]);
    }

    public function testEscapeColumn()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('"column_name_id"', $adapter->escapeColumn('columnName', true));
        $this->assertEquals('"column_name"', $adapter->escapeColumn('columnName'));
        $this->assertEquals('"table_name"."column_name_id"', $adapter->escapeColumn('tableName.column#Name', true));
        $this->assertEquals('"table_name"."column_name"', $adapter->escapeColumn('tableName.column#Name'));
        $this->assertEquals('"sha256_hash"', $adapter->escapeColumn('sha256Hash'));
        $this->assertEquals('"oauth2_client_id"', $adapter->escapeColumn('oauth2Client', true));
        $this->assertEquals('"oauth2_client"."sha256_hash"', $adapter->escapeColumn('oauth2Client.sha256#Hash'));
    }

    public function testEscapeValue()
    {
        $adapter = new AdapterSqlite();
        $this->assertEmpty($adapter->escapeValue(null, ComparisonOperator::isNull));
        $this->assertEmpty($adapter->escapeValue(null, ComparisonOperator::isNotNull));
        $this->assertEquals('( 1,sample,? )', $adapter->escapeValue([1, 'sample', Placeholder::placeholder], ComparisonOperator::in));
        $this->assertEquals('( 1,sample,? )', $adapter->escapeValue([1, 'sample', Placeholder::placeholder], ComparisonOperator::notIn));
        $this->assertEquals('1', $adapter->escapeValue(1));
        $this->assertEquals('sample', $adapter->escapeValue('sample'));
        $this->assertEquals(Placeholder::placeholder->getAdapterVersion(AdapterType::sqlite), $adapter->escapeValue(Placeholder::placeholder));
        $this->assertEquals('?', $adapter->escapeValue(Placeholder::placeholder));
    }

    public function testOpenBlockAndCloseBlock()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('( ', $adapter->openBlock());
        $this->assertEquals(' )', $adapter->closeBlock());
    }

    public function testOpCount()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('COUNT(*) as _numrows', $adapter->opCOUNT('', false));
        $this->assertEquals('COUNT("column_name") as _numrows', $adapter->opCOUNT('column#Name', false));
        $this->assertEquals('COUNT(DISTINCT "table_name"."column_name") as _numrows', $adapter->opCOUNT('table-Name.column#Name', true));
    }

    public function testOpAggregationFunction()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('AVG("price")', $adapter->opAggregationFunction(AggregationFunction::avg, 'price', null, false));
        $this->assertEquals('SUM(DISTINCT "amount") as "total"', $adapter->opAggregationFunction(AggregationFunction::sum, 'amount', 'total', true));
    }

    public function testEscapeJsonPath()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('?', $adapter->escapeJsonPath(Placeholder::placeholder));
        $this->assertEquals("'$'", $adapter->escapeJsonPath('$'));
        $this->assertEquals("'$.color'", $adapter->escapeJsonPath('$.color'));
        $this->assertEquals("'$.sizes[0].label_text'", $adapter->escapeJsonPath('$.sizes[0].label_text'));
    }

    public function testEscapeJsonPathWithInvalidPath()
    {
        $adapter = new AdapterSqlite();
        foreach (['color', '$.', '$.1color', "$.color' OR '1'='1", '$."two words"', '$.*', '$[*]', '$**.color', '$.color[-1]'] as $invalidPath) {
            try {
                $adapter->escapeJsonPath($invalidPath);
                $this->fail('Invalid JSON path accepted: ' . $invalidPath);
            } catch (AdapterException $exception) {
                $this->assertStringContainsString('Invalid JSON path', $exception->getMessage());
            }
        }
    }

    public function testOpJsonExtract()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals("CAST( JSON_EXTRACT( \"attributes\", '$.color' ) AS TEXT )", $adapter->opJsonExtract('attributes', '$.color', JsonValueType::string));
        $this->assertEquals("CAST( JSON_EXTRACT( \"attributes\", '$.quantity' ) AS INTEGER )", $adapter->opJsonExtract('attributes', '$.quantity', JsonValueType::integer));
        $this->assertEquals("CAST( JSON_EXTRACT( \"attributes\", '$.price' ) AS REAL )", $adapter->opJsonExtract('attributes', '$.price', JsonValueType::decimal));
        $this->assertEquals("( JSON_TYPE( \"attributes\", '$.onSale' ) = 'true' )", $adapter->opJsonExtract('attributes', '$.onSale', JsonValueType::boolean));
        $this->assertEquals("JSON_EXTRACT( \"attributes\", '$.tags' )", $adapter->opJsonExtract('attributes', '$.tags', JsonValueType::json));
        $this->assertEquals("CAST( JSON_EXTRACT( \"product_attributes\", ? ) AS TEXT )", $adapter->opJsonExtract('productAttributes', Placeholder::placeholder, JsonValueType::string));
        $this->assertEquals("CAST( JSON_EXTRACT( \"attributes\", '$.color' ) AS TEXT ) as \"main_color\"", $adapter->opJsonExtract('attributes', '$.color', JsonValueType::string, 'mainColor'));
    }

    public function testOpJsonCondition()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals("CAST( JSON_EXTRACT( \"attributes\", '$.color' ) AS TEXT ) = ?", $adapter->opJsonCondition('attributes', '$.color', ComparisonOperator::equal, Placeholder::placeholder, JsonValueType::string));
        $this->assertEquals("CAST( JSON_EXTRACT( \"attributes\", '$.price' ) AS REAL ) > ?", $adapter->opJsonCondition('attributes', '$.price', ComparisonOperator::greater, Placeholder::placeholder, JsonValueType::decimal));
        $this->assertEquals("( JSON_TYPE( \"attributes\", '$.onSale' ) = 'true' ) = ?", $adapter->opJsonCondition('attributes', '$.onSale', ComparisonOperator::equal, Placeholder::placeholder, JsonValueType::boolean));
        $this->assertEquals("CAST( JSON_EXTRACT( \"attributes\", '$.discount' ) AS TEXT ) IS NULL ", $adapter->opJsonCondition('attributes', '$.discount', ComparisonOperator::isNull, Placeholder::placeholder, JsonValueType::string));
    }

    public function testOpJsonConditionWithJsonValueType()
    {
        $this->expectException(AdapterException::class);
        $adapter = new AdapterSqlite();
        $adapter->opJsonCondition('attributes', '$.tags', ComparisonOperator::equal, Placeholder::placeholder, JsonValueType::json);
    }

    public function testOpJsonContains()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals("JSON_CONTAINS( \"attributes\", JSON_QUOTE( ? ), '$.tags' )", $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::string, '$.tags'));
        $this->assertEquals("JSON_CONTAINS( \"attributes\", CAST( ? AS TEXT ), '$.sizes' )", $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::integer, '$.sizes'));
        $this->assertEquals("JSON_CONTAINS( \"attributes\", CAST( ? AS TEXT ), '$.prices' )", $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::decimal, '$.prices'));
        $this->assertEquals("JSON_CONTAINS( \"attributes\", IIF( ?, 'true', 'false' ), '$.flags' )", $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::boolean, '$.flags'));
        $this->assertEquals("JSON_CONTAINS( \"attributes\", ? )", $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::json));
        $this->assertEquals("JSON_CONTAINS( \"attributes\", ?, ? )", $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::json, Placeholder::placeholder));
    }

    public function testOpJsonContainsPath()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals("JSON_TYPE( \"attributes\", '$.discount' ) IS NOT NULL", $adapter->opJsonContainsPath('attributes', '$.discount'));
        $this->assertEquals("JSON_TYPE( \"attributes\", ? ) IS NOT NULL", $adapter->opJsonContainsPath('attributes', Placeholder::placeholder));
    }

    public function testOpJsonIsNull()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals("JSON_TYPE( \"attributes\", '$.discount' ) = 'null'", $adapter->opJsonIsNull('attributes', '$.discount'));
        $this->assertEquals("JSON_TYPE( \"attributes\", ? ) = 'null'", $adapter->opJsonIsNull('attributes', Placeholder::placeholder));
    }

    public function testOpFulltextIndexThrowsNotSupportedException()
    {
        $adapter = new AdapterSqlite();
        $this->expectException(NotSupportedException::class);
        $adapter->opFulltextIndex(['columnOne'], Placeholder::placeholder, TextSearchMode::inNaturaLanguageMode, null);
    }

    public function testFulltextConditionSintaxThrowsNotSupportedException()
    {
        $adapter = new AdapterSqlite();
        $this->expectException(NotSupportedException::class);
        $adapter->fulltextConditionSintax(['columnOne'], Placeholder::placeholder, TextSearchMode::inNaturaLanguageMode);
    }

    public function testOpDecryptFunctionThrowsNotSupportedException()
    {
        $adapter = new AdapterSqlite();
        $this->expectException(NotSupportedException::class);
        $adapter->opDecryptFunction('secret', 'secretInitializationVector');
    }

    public function testEnumerationsSupportSqlite()
    {
        foreach (AggregationFunction::cases() as $aggregationFunction) {
            $this->assertNotEmpty($aggregationFunction->getAdapterVersion(AdapterType::sqlite));
        }
        foreach ([Condition::cases(), Indexing::cases(), JoinType::cases(), Keyword::cases(), LogicalOperator::cases(), Placeholder::cases(), Statement::cases()] as $cases) {
            foreach ($cases as $case) {
                $this->assertNotEmpty($case->getAdapterVersion(AdapterType::sqlite));
            }
        }
        foreach (ComparisonOperator::cases() as $comparisonOperator) {
            if ($comparisonOperator !== ComparisonOperator::against) {
                $this->assertNotEmpty($comparisonOperator->getAdapterVersion(AdapterType::sqlite));
            }
        }
    }

    public function testFulltextEnumerationsAreNotSupportedOnSqlite()
    {
        foreach (TextSearchMode::cases() as $textSearchMode) {
            try {
                $textSearchMode->getAdapterVersion(AdapterType::sqlite);
                $this->fail('TextSearchMode accepted by SQLite adapter');
            } catch (NotSupportedException $exception) {
                $this->assertStringContainsString('not supported', $exception->getMessage());
            }
        }
        $this->expectException(NotSupportedException::class);
        ComparisonOperator::against->getAdapterVersion(AdapterType::sqlite);
    }

    public function testParseSelect()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('SELECT * FROM "table_name" WHERE "table_name"."id" = 1 ', $adapter->parseSelect(false, ['*'], '"table_name"', ['"table_name"."id" = 1'], [], [], [], 0, 0));
        $this->assertEquals('SELECT DISTINCT "table_name"."column_name_one","table_name"."column_name_two" FROM "table_name" WHERE "table_name"."id" = 1 GROUP BY "table_name"."column_name_one" HAVING "value" ORDER BY "table_name"."id" ASC LIMIT 10 OFFSET 1 ',
                $adapter->parseSelect(true, ['"table_name"."column_name_one"', '"table_name"."column_name_two"'], '"table_name"', ['"table_name"."id" = 1'], ['"table_name"."column_name_one"'], ['"value"'], ['"table_name"."id" ASC'], 1, 10));
    }

    public function testParseInsert()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('INSERT INTO "table_name" ("column_name_one","column_name_two") VALUES ("valueOne","valueTwo")', $adapter->parseInsert('"table_name"', ['"column_name_one"', '"column_name_two"'], ['"valueOne"', '"valueTwo"']));
    }

    public function testParseUpdate()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('UPDATE "table_name" SET "column_name_one" = "valueOne","column_name_two" = "valueTwo" WHERE "table_name"."id" = 1', $adapter->parseUpdate('"table_name"', ['"column_name_one"', '"column_name_two"'], ['"valueOne"', '"valueTwo"'], ['"table_name"."id" = 1']));
    }

    public function testParseDelete()
    {
        $adapter = new AdapterSqlite();
        $this->assertEquals('DELETE FROM "table_name" WHERE "table_name"."id" = 1', $adapter->parseDelete('"table_name"', ['"table_name"."id" = 1']));
    }

    public function testBuildJoinOnForeignKey()
    {
        $adapter = new AdapterSqlite();
        $joinMetadata = $adapter->buildJoinOnForeignKey(JoinType::left, 'parentSelfReferencedSample', SelfReferencedSample::class, '"self_referenced_sample"');
        $this->assertSame('"parent_self_referenced_sample"', $joinMetadata['alias']);
        $this->assertSame('parentSelfReferencedSample', $joinMetadata['aliasPath']);
        $this->assertSame('"self_referenced_sample"."parent_self_referenced_sample_id" = "parent_self_referenced_sample".id', $joinMetadata['on']);
    }

    public function testBuildJoinedColumns()
    {
        $adapter = new AdapterSqlite();
        $this->assertSame([
            '"parent_self_referenced_sample"."id" AS parentSelfReferencedSample__id',
            '"parent_self_referenced_sample"."parent_self_referenced_sample_id" AS parentSelfReferencedSample__parentSelfReferencedSample',
            '"parent_self_referenced_sample"."base_sample_id" AS parentSelfReferencedSample__baseSample',
            '"parent_self_referenced_sample"."text" AS parentSelfReferencedSample__text',
            '"parent_self_referenced_sample"."nullable_text" AS parentSelfReferencedSample__nullableText',
                ], $adapter->buildJoinedColumns('parentSelfReferencedSample', SelfReferencedSample::class));
    }

    public function testSelectWithJoinAndConditionsOnColumnsOfJoinedTable()
    {
        $adapter = new AdapterSqlite();
        $query = new Query($adapter);
        $query->setTable(SelfReferencedSample::class)
                ->appendJoinOnForeignKey(JoinType::left, 'parentSelfReferencedSample', SelfReferencedSample::class)
                ->setWhere()
                ->appendCondition('id', ComparisonOperator::equal)
                ->appendAnd()
                ->appendCondition('parentSelfReferencedSample.text', ComparisonOperator::equal)
                ->close();
        $this->assertSame('SELECT "self_referenced_sample".* FROM "self_referenced_sample" LEFT JOIN "self_referenced_sample" AS "parent_self_referenced_sample" ON "self_referenced_sample"."parent_self_referenced_sample_id" = "parent_self_referenced_sample".id WHERE "self_referenced_sample"."id" = ? AND "parent_self_referenced_sample"."text" = ? ', $query->getCommandToExecute());
    }

    public function testSelectWithRegexConditions()
    {
        $adapter = new AdapterSqlite();
        $query = new Query($adapter);
        $query->setTable(SelfReferencedSample::class)
                ->setWhere()
                ->appendCondition('text', ComparisonOperator::regex)
                ->appendAnd()
                ->appendCondition('text', ComparisonOperator::notRegex)
                ->close();
        $this->assertSame('SELECT "self_referenced_sample".* FROM "self_referenced_sample" WHERE "self_referenced_sample"."text" REGEXP ? AND "self_referenced_sample"."text" NOT REGEXP ? ', $query->getCommandToExecute());
    }

    public function testSelectWithJsonConditions()
    {
        $adapter = new AdapterSqlite();
        $query = new Query($adapter);
        $query->setTable(SelfReferencedSample::class)
                ->setWhere()
                ->appendJsonCondition('text', '$.price', ComparisonOperator::greater)
                ->appendAnd()
                ->appendJsonContainsCondition('text', JsonValueType::string, Placeholder::placeholder, '$.tags')
                ->appendAnd()
                ->appendJsonPathExistsCondition('text', '$.discount')
                ->appendAnd()
                ->appendJsonNullCondition('text', '$.discount')
                ->close();
        $this->assertSame('SELECT "self_referenced_sample".* FROM "self_referenced_sample" WHERE '
                . "CAST( JSON_EXTRACT( \"self_referenced_sample\".\"text\", '$.price' ) AS TEXT ) > ? "
                . "AND JSON_CONTAINS( \"self_referenced_sample\".\"text\", JSON_QUOTE( ? ), '$.tags' ) "
                . "AND JSON_TYPE( \"self_referenced_sample\".\"text\", '$.discount' ) IS NOT NULL "
                . "AND JSON_TYPE( \"self_referenced_sample\".\"text\", '$.discount' ) = 'null' ", $query->getCommandToExecute());
    }

    public function testGetLastErrorWithoutConnection()
    {
        $adapter = $this->createInMemoryAdapter();
        $this->assertSame('', $adapter->getLastErrorMsg());
        $this->assertSame('-1', $adapter->getLastErrorCode());
    }

    public function testDefaultDatabaseIsInMemory()
    {
        AdapterSqlite::setConnection(null);
        $adapter = new AdapterSqlite();
        try {
            $this->assertSame(1, (int) $adapter->select('SELECT 1 AS value')->fetch()->value);
        } finally {
            $adapter->close();
        }
    }

    public function testInMemoryCrud()
    {
        $adapter = $this->createInMemoryAdapter();
        try {
            $this->assertTrue($adapter->execute('CREATE TABLE item (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, price REAL, available INTEGER, attributes TEXT)'));
            $this->assertTrue($adapter->execute('INSERT INTO item (name, price, available, attributes) VALUES (?, ?, ?, ?)', ['widget', 9.5, true, '{"color":"red"}'], [DataType::typeString, DataType::typeDecimal, DataType::typeBoolean, DataType::typeJson]));
            $this->assertSame(1, $adapter->lastInsertId());

            $resultSet = $adapter->select('SELECT * FROM item');
            $this->assertInstanceOf(ResultSetSqlite::class, $resultSet);
            $this->assertSame(1, $resultSet->numRows());
            $row = $resultSet->fetch();
            $this->assertSame(1, $row->id);
            $this->assertSame('widget', $row->name);
            $this->assertEquals(9.5, $row->price);
            $this->assertEquals(1, $row->available);
            $this->assertSame('{"color":"red"}', $row->attributes);

            $this->assertTrue($adapter->execute('UPDATE item SET name = ? WHERE id = ?', ['gadget', 1], [DataType::typeString, DataType::typeInteger]));
            $this->assertSame('gadget', $adapter->select('SELECT name FROM item WHERE id = ?', [1], [DataType::typeInteger])->fetch()->name);
            $this->assertTrue($adapter->execute('DELETE FROM item WHERE id = ?', [1], [DataType::typeInteger]));
            $this->assertSame(0, $adapter->select('SELECT * FROM item')->numRows());
        } finally {
            $adapter->close();
        }
    }

    public function testTransactionsCommitAndRollback()
    {
        $adapter = $this->createInMemoryAdapter();
        try {
            $adapter->execute('CREATE TABLE item (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)');
            $this->assertTrue($adapter->beginTransaction());
            $adapter->execute('INSERT INTO item (name) VALUES (?)', ['rolledBack'], [DataType::typeString]);
            $this->assertTrue($adapter->rollbackTransaction());
            $this->assertSame(0, $adapter->select('SELECT * FROM item')->numRows());

            $this->assertTrue($adapter->beginTransaction());
            $adapter->execute('INSERT INTO item (name) VALUES (?)', ['committed'], [DataType::typeString]);
            $this->assertTrue($adapter->commitTransaction());
            $this->assertSame(1, $adapter->select('SELECT * FROM item')->numRows());
        } finally {
            $adapter->close();
        }
    }

    public function testRegexpCondition()
    {
        $adapter = $this->createInMemoryAdapter();
        try {
            $adapter->execute('CREATE TABLE word (id INTEGER PRIMARY KEY AUTOINCREMENT, text TEXT)');
            $adapter->execute('INSERT INTO word (text) VALUES (?), (?), (?)', ['Hello', 'world', '42'], [DataType::typeString, DataType::typeString, DataType::typeString]);
            $condition = '"text" ' . $adapter->parseComparisonOperator(ComparisonOperator::regex) . ' ' . $adapter->escapeValue(Placeholder::placeholder);
            $this->assertSame(2, $adapter->select('SELECT * FROM word WHERE ' . $condition, ['^h|^w'], [DataType::typeString])->numRows());
            $notCondition = '"text" ' . $adapter->parseComparisonOperator(ComparisonOperator::notRegex) . ' ' . $adapter->escapeValue(Placeholder::placeholder);
            $this->assertSame(1, $adapter->select('SELECT * FROM word WHERE ' . $notCondition, ['^h|^w'], [DataType::typeString])->numRows());
        } finally {
            $adapter->close();
        }
    }

    public function testRegexpWithNullOperandsAndInvalidPattern()
    {
        $adapter = $this->createInMemoryAdapter();
        try {
            $this->assertNull($adapter->select("SELECT NULL REGEXP 'a' AS result")->fetch()->result);
            $this->assertNull($adapter->select("SELECT 'a' REGEXP NULL AS result")->fetch()->result);
            $this->assertNull($adapter->select('SELECT ? REGEXP ? AS result', [null, 'a'], [DataType::typeNull, DataType::typeString])->fetch()->result);
            $this->assertSame(1, $adapter->select("SELECT 'a' NOT REGEXP 'b' AS result")->fetch()->result);
            $this->assertSame(0, $adapter->select("SELECT 'a' NOT REGEXP 'a' AS result")->fetch()->result);
            try {
                $adapter->select('SELECT ? REGEXP ? AS result', ['a', '['], [DataType::typeString, DataType::typeString]);
                $this->fail('Invalid regular expression accepted');
            } catch (AdapterException $exception) {
                $this->assertStringContainsString('Invalid regular expression', $exception->getMessage());
            }
        } finally {
            $adapter->close();
        }
    }

    public function testJsonFunctionsAgainstRealDatabase()
    {
        $adapter = $this->createInMemoryAdapter();
        try {
            $adapter->execute('CREATE TABLE product (id INTEGER PRIMARY KEY AUTOINCREMENT, attributes TEXT)');
            $adapter->execute('INSERT INTO product (attributes) VALUES (?)', ['{"color":"red","tags":["red","blue"],"sizes":[9,10.5],"onSale":true,"discount":null,"obj":{"a":1,"b":2},"nested":{"inner":[{"x":"y"}]}}'], [DataType::typeJson]);

            $row = $adapter->select('SELECT ' . $adapter->opJsonExtract('attributes', '$.color', JsonValueType::string) . ' AS color FROM product')->fetch();
            $this->assertSame('red', $row->color);

            $booleanQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonCondition('attributes', '$.onSale', ComparisonOperator::equal, Placeholder::placeholder, JsonValueType::boolean);
            $this->assertSame(1, $adapter->select($booleanQuery, [true], [DataType::typeBoolean])->numRows());
            $this->assertSame(0, $adapter->select($booleanQuery, [false], [DataType::typeBoolean])->numRows());

            $integerQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonCondition('attributes', '$.sizes[0]', ComparisonOperator::equal, Placeholder::placeholder, JsonValueType::integer);
            $this->assertSame(1, $adapter->select($integerQuery, [9], [DataType::typeInteger])->numRows());

            $decimalQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonCondition('attributes', '$.sizes[1]', ComparisonOperator::greater, Placeholder::placeholder, JsonValueType::decimal);
            $this->assertSame(1, $adapter->select($decimalQuery, [10], [DataType::typeDecimal])->numRows());

            $stringContainsQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::string, '$.tags');
            $this->assertSame(1, $adapter->select($stringContainsQuery, ['blue'], [DataType::typeString])->numRows());
            $this->assertSame(0, $adapter->select($stringContainsQuery, ['green'], [DataType::typeString])->numRows());

            $integerContainsQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::integer, '$.sizes');
            $this->assertSame(1, $adapter->select($integerContainsQuery, [9], [DataType::typeInteger])->numRows());
            $this->assertSame(0, $adapter->select($integerContainsQuery, [11], [DataType::typeInteger])->numRows());

            $decimalContainsQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::decimal, '$.sizes');
            $this->assertSame(1, $adapter->select($decimalContainsQuery, [10.5], [DataType::typeDecimal])->numRows());

            $booleanContainsQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::boolean, '$.onSale');
            $this->assertSame(1, $adapter->select($booleanContainsQuery, [true], [DataType::typeBoolean])->numRows());
            $this->assertSame(0, $adapter->select($booleanContainsQuery, [false], [DataType::typeBoolean])->numRows());

            $jsonContainsQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::json, '$.tags');
            $this->assertSame(1, $adapter->select($jsonContainsQuery, ['["red","blue"]'], [DataType::typeJson])->numRows());
            $this->assertSame(1, $adapter->select($jsonContainsQuery, ['["blue"]'], [DataType::typeJson])->numRows());
            $this->assertSame(0, $adapter->select($jsonContainsQuery, ['["red","green"]'], [DataType::typeJson])->numRows());

            $nestedObjectContainsQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::json, '$.obj');
            $this->assertSame(1, $adapter->select($nestedObjectContainsQuery, ['{"a":1}'], [DataType::typeJson])->numRows());
            $this->assertSame(0, $adapter->select($nestedObjectContainsQuery, ['{"a":2}'], [DataType::typeJson])->numRows());

            $rootObjectContainsQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::json);
            $this->assertSame(1, $adapter->select($rootObjectContainsQuery, ['{"obj":{"b":2}}'], [DataType::typeJson])->numRows());
            $this->assertSame(1, $adapter->select($rootObjectContainsQuery, ['{"nested":{"inner":[{"x":"y"}]}}'], [DataType::typeJson])->numRows());
            $this->assertSame(0, $adapter->select($rootObjectContainsQuery, ['{"nested":{"inner":[{"x":"z"}]}}'], [DataType::typeJson])->numRows());

            $pathExistsQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContainsPath('attributes', '$.discount');
            $this->assertSame(1, $adapter->select($pathExistsQuery)->numRows());
            $this->assertSame(0, $adapter->select('SELECT * FROM product WHERE ' . $adapter->opJsonContainsPath('attributes', '$.missing'))->numRows());

            $isNullQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonIsNull('attributes', '$.discount');
            $this->assertSame(1, $adapter->select($isNullQuery)->numRows());
            $this->assertSame(0, $adapter->select('SELECT * FROM product WHERE ' . $adapter->opJsonIsNull('attributes', '$.missing'))->numRows());

            $missingPathQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::string, '$.missing');
            $this->assertSame(0, $adapter->select($missingPathQuery, ['x'], [DataType::typeString])->numRows());

            $placeholderPathQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::string, Placeholder::placeholder);
            $this->assertSame(1, $adapter->select($placeholderPathQuery, ['red', '$.tags'], [DataType::typeString, DataType::typeString])->numRows());
            $this->assertSame(0, $adapter->select($placeholderPathQuery, ['red', '$.obj'], [DataType::typeString, DataType::typeString])->numRows());

            $quotedKeyQuery = 'SELECT * FROM product WHERE ' . $adapter->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::string, Placeholder::placeholder);
            $this->assertSame(1, $adapter->select($quotedKeyQuery, ['red', '$."color"'], [DataType::typeString, DataType::typeString])->numRows());
        } finally {
            $adapter->close();
        }
    }

    public function testForeignKeysAreEnforced()
    {
        $adapter = $this->createInMemoryAdapter();
        try {
            $adapter->execute('CREATE TABLE parent (id INTEGER PRIMARY KEY)');
            $adapter->execute('CREATE TABLE child (id INTEGER PRIMARY KEY, parent_id INTEGER NOT NULL REFERENCES parent(id))');
            $adapter->execute('INSERT INTO parent (id) VALUES (1)');
            $this->assertTrue($adapter->execute('INSERT INTO child (id, parent_id) VALUES (2, 1)'));
            try {
                $adapter->execute('INSERT INTO child (id, parent_id) VALUES (3, 99)');
                $this->fail('Foreign key violation not detected');
            } catch (\Throwable $exception) {
                $this->assertStringContainsString('FOREIGN KEY', $exception->getMessage());
            }
        } finally {
            $adapter->close();
        }
    }

    public function testJsonContainsEdgeCases()
    {
        $adapter = $this->createInMemoryAdapter();
        try {
            $select = fn (string $document, string $candidate, ?string $path = null): mixed => $adapter->select(
                    'SELECT JSON_CONTAINS(?, ?, ?) AS result',
                    [$document, $candidate, $path],
                    [DataType::typeString, DataType::typeString, $path === null ? DataType::typeNull : DataType::typeString]
                    )->fetch()->result;
            $selectTwo = fn (string $document, string $candidate): mixed => $adapter->select(
                    'SELECT JSON_CONTAINS(?, ?) AS result',
                    [$document, $candidate],
                    [DataType::typeString, DataType::typeString]
                    )->fetch()->result;
            $this->assertSame(1, $select('{"a":[1,2]}', '1', '$.a[0]'));
            $this->assertNull($select('{"a":[1,2]}', '1', '$.a[2]'));
            $this->assertNull($adapter->select('SELECT JSON_CONTAINS(?, ?) AS result', [null, '1'], [DataType::typeNull, DataType::typeString])->fetch()->result);
            $this->assertNull($adapter->select('SELECT JSON_CONTAINS(?, ?) AS result', ['1', null], [DataType::typeString, DataType::typeNull])->fetch()->result);
            $this->assertNull($select('{"a":1}', '1', null));
            $this->assertSame(0, $selectTwo('[1]', '{"a":1}'));
            $this->assertSame(0, $selectTwo('"x"', '5'));
            $this->assertSame(1, $selectTwo('null', 'null'));
            $this->assertSame(1, $selectTwo('[null]', 'null'));
            $this->assertSame(1, $select('{"a\"b":1}', '1', '$."a\"b"'));

            foreach (['color', '', '$.', '$.a-b', '$.a[', '$.a[x]', '$.a[0]x', '$."unterminated', '$."abc\\'] as $invalidPath) {
                try {
                    $select('{"a":1}', '1', $invalidPath);
                    $this->fail('Invalid JSON path accepted: ' . $invalidPath);
                } catch (AdapterException $exception) {
                    $this->assertStringContainsString('Invalid JSON path', $exception->getMessage());
                }
            }
            try {
                $adapter->select("SELECT JSON_CONTAINS('not json', '1') AS result");
                $this->fail('Invalid JSON document accepted');
            } catch (AdapterException $exception) {
                $this->assertStringContainsString('Invalid JSON document', $exception->getMessage());
            }
        } finally {
            $adapter->close();
        }
    }
}
