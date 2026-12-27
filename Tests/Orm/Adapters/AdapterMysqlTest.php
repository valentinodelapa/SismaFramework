<?php

/*
 * The MIT License
 *
 * Copyright (c) 2023-present Valentino de Lapa.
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
use SismaFramework\Orm\Adapters\AdapterMysql;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\Enumerations\AdapterType;
use SismaFramework\Orm\Enumerations\AggregationFunction;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\ForeignKeyAction;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\Enumerations\JoinType;
use SismaFramework\Orm\Enumerations\JsonValueType;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\Enumerations\TextSearchMode;
use SismaFramework\Orm\Exceptions\AdapterException;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Orm\HelperClasses\Query;
use SismaFramework\Orm\HelperClasses\Schema\ColumnDefinition;
use SismaFramework\Orm\HelperClasses\Schema\ForeignKeyDefinition;
use SismaFramework\Orm\HelperClasses\Schema\IndexDefinition;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;
use SismaFramework\Orm\ResultSets\ResultSetMysql;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Entities\SelfReferencedSample;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
class AdapterMysqlTest extends TestCase
{

    private Config $configStub;
    private DataMapper $dataMapperMock;
    private \PDO $connectionMock;

    #[\Override]
    public function setUp(): void
    {
        $logDirectoryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('log_', true) . DIRECTORY_SEPARATOR;
        $this->configStub = $this->createStub(Config::class);
        $this->configStub->method('__get')
                ->willReturnMap([
                    ['defaultOrmAdapterType', AdapterType::mysql],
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
        $this->dataMapperMock = $this->createStub(DataMapper::class);
        $this->connectionMock = $this->createStub(\PDO::class);
        AdapterMysql::setConnection($this->connectionMock);
    }

    public function testAllColumns()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('*', $adapterMysql->allColumns());
        $this->assertEquals('users.*', $adapterMysql->allColumns('users'));
    }

    public function testEscapeIdentifier()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('*', $adapterMysql->escapeIdentifier("*"));
        $this->assertEquals('1', $adapterMysql->escapeIdentifier("1"));
        $this->assertEquals('1.1', $adapterMysql->escapeIdentifier("1.1"));
        $this->assertEquals('`Table`.`column_name`', $adapterMysql->escapeIdentifier("T-a#b@le.c#ol(umn_name"));
        $this->assertEquals('`Tabl4e`.`co8lumn_name2`', $adapterMysql->escapeIdentifier("T-a#b@l4e.c#o8l(umn_name2"));
    }

    public function testEscapeTable()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('`table_name`', $adapterMysql->escapeTable("tableName"));
        $this->assertEquals('`table_name`', $adapterMysql->escapeTable("table#Name"));
        $this->assertEquals('`oauth2_client`', $adapterMysql->escapeTable("Oauth2Client"));
    }

    public function testEscapeOrderIndexing()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals("ASC", $adapterMysql->escapeOrderIndexing(Indexing::asc));
        $this->assertEquals("DESC", $adapterMysql->escapeOrderIndexing(Indexing::desc));
        $this->assertEquals("ASC", $adapterMysql->escapeOrderIndexing("ASC"));
        $this->assertEquals("DESC", $adapterMysql->escapeOrderIndexing("DESC"));
        $this->assertEmpty($adapterMysql->escapeOrderIndexing("B"));
        $this->assertEmpty($adapterMysql->escapeOrderIndexing());
    }

    public function testEscapeColumns()
    {
        $adapterMysql = new AdapterMysql();
        $escapedColumns = $adapterMysql->escapeColumns(['columnName', 'tableName.column#Name']);
        $this->assertIsArray($escapedColumns);
        $this->assertEquals('`column_name`', $escapedColumns[0]);
        $this->assertEquals('`table_name`.`column_name`', $escapedColumns[1]);
    }

    public function testEscapeColumn()
    {

        $adapterMysql = new AdapterMysql();
        $this->assertEquals('`column_name_id`', $adapterMysql->escapeColumn('columnName', true));
        $this->assertEquals('`column_name`', $adapterMysql->escapeColumn('columnName'));
        $this->assertEquals('`table_name`.`column_name_id`', $adapterMysql->escapeColumn('tableName.column#Name', true));
        $this->assertEquals('`table_name`.`column_name`', $adapterMysql->escapeColumn('tableName.column#Name'));
        $this->assertEquals('`sha256_hash`', $adapterMysql->escapeColumn('sha256Hash'));
        $this->assertEquals('`oauth2_client_id`', $adapterMysql->escapeColumn('oauth2Client', true));
        $this->assertEquals('`oauth2_client`.`sha256_hash`', $adapterMysql->escapeColumn('oauth2Client.sha256#Hash'));
    }

    public function testEscapeValue()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEmpty($adapterMysql->escapeValue(null, ComparisonOperator::isNull));
        $this->assertEmpty($adapterMysql->escapeValue(null, ComparisonOperator::isNotNull));
        $this->assertEmpty($adapterMysql->escapeValue(1, ComparisonOperator::isNull));
        $this->assertEmpty($adapterMysql->escapeValue(1, ComparisonOperator::isNotNull));
        $this->assertEmpty($adapterMysql->escapeValue('sample', ComparisonOperator::isNull));
        $this->assertEmpty($adapterMysql->escapeValue('sample', ComparisonOperator::isNotNull));
        $this->assertEmpty($adapterMysql->escapeValue(Placeholder::placeholder, ComparisonOperator::isNull));
        $this->assertEmpty($adapterMysql->escapeValue(Placeholder::placeholder, ComparisonOperator::isNotNull));

        $this->assertEquals('( 1,sample,? )', $adapterMysql->escapeValue([1, 'sample', Placeholder::placeholder], ComparisonOperator::in));
        $this->assertEquals('( 1,sample,? )', $adapterMysql->escapeValue([1, 'sample', Placeholder::placeholder], ComparisonOperator::notIn));
        $this->assertEquals('( sample )', $adapterMysql->escapeValue('sample', ComparisonOperator::in));
        $this->assertEquals('( sample )', $adapterMysql->escapeValue('sample', ComparisonOperator::notIn));

        $this->assertEquals('1', $adapterMysql->escapeValue(1));
        $this->assertEquals('sample', $adapterMysql->escapeValue('sample'));
        $this->assertEquals(Placeholder::placeholder->getAdapterVersion(AdapterType::mysql), $adapterMysql->escapeValue(Placeholder::placeholder));
        $sismaDateTime = new SismaDateTime();
        $this->assertEquals($sismaDateTime->format('Y-m-d H:i:s'), $adapterMysql->escapeValue($sismaDateTime));
        $this->assertEquals('{"key":"value"}', $adapterMysql->escapeValue(new SismaJson(['key' => 'value'])));
        $baseSample = new BaseSample();
        $baseSample->id = 1;
        $this->assertEquals('1', $adapterMysql->escapeValue($baseSample));
        $this->assertEquals('1', $adapterMysql->escapeValue([1, 'sample', Placeholder::placeholder]));
    }

    public function testOpenBlock()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('( ', $adapterMysql->openBlock());
    }

    public function testCloseBlock()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals(' )', $adapterMysql->closeBlock());
    }

    public function testOpAnd()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('AND', $adapterMysql->opAND());
    }

    public function testOpOr()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('OR', $adapterMysql->opOR());
    }

    public function testOpNot()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('NOT', $adapterMysql->opNOT());
    }

    public function testOpCount()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('COUNT(*) as _numrows', $adapterMysql->opCOUNT('', false));
        $this->assertEquals('COUNT(*) as _numrows', $adapterMysql->opCOUNT('*', false));
        $this->assertEquals('COUNT(`column_name`) as _numrows', $adapterMysql->opCOUNT('column#Name', false));
        $this->assertEquals('COUNT(`table_name`.`column_name`) as _numrows', $adapterMysql->opCOUNT('table-Name.column#Name', false));
        $this->assertEquals('COUNT(DISTINCT `column_name`) as _numrows', $adapterMysql->opCOUNT('column#Name', true));
        $this->assertEquals('COUNT(DISTINCT `table_name`.`column_name`) as _numrows', $adapterMysql->opCOUNT('table-Name.column#Name', true));
    }

    public function testOpAggregationFunctionAVG()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('AVG(`price`)', $adapterMysql->opAggregationFunction(AggregationFunction::avg, 'price', null, false));
        $this->assertEquals('AVG(`price`) as `avg_price`', $adapterMysql->opAggregationFunction(AggregationFunction::avg, 'price', 'avgPrice', false));
        $this->assertEquals('AVG(DISTINCT `price`) as `avg_price`', $adapterMysql->opAggregationFunction(AggregationFunction::avg, 'price', 'avgPrice', true));
        $this->assertEquals('AVG(`table_name`.`column_name`) as `avg_column`', $adapterMysql->opAggregationFunction(AggregationFunction::avg, 'tableName.columnName', 'avgColumn', false));
    }

    public function testOpAggregationFunctionSUM()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('SUM(`amount`)', $adapterMysql->opAggregationFunction(AggregationFunction::sum, 'amount', null, false));
        $this->assertEquals('SUM(`amount`) as `total`', $adapterMysql->opAggregationFunction(AggregationFunction::sum, 'amount', 'total', false));
        $this->assertEquals('SUM(DISTINCT `amount`) as `total`', $adapterMysql->opAggregationFunction(AggregationFunction::sum, 'amount', 'total', true));
        $this->assertEquals('SUM(`table_name`.`column_name`) as `sum_column`', $adapterMysql->opAggregationFunction(AggregationFunction::sum, 'tableName.columnName', 'sumColumn', false));
    }

    public function testOpAggregationFunctionMAX()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('MAX(`score`)', $adapterMysql->opAggregationFunction(AggregationFunction::max, 'score', null, false));
        $this->assertEquals('MAX(`score`) as `max_score`', $adapterMysql->opAggregationFunction(AggregationFunction::max, 'score', 'maxScore', false));
        $this->assertEquals('MAX(DISTINCT `score`) as `max_score`', $adapterMysql->opAggregationFunction(AggregationFunction::max, 'score', 'maxScore', true));
        $this->assertEquals('MAX(`table_name`.`column_name`) as `max_column`', $adapterMysql->opAggregationFunction(AggregationFunction::max, 'tableName.columnName', 'maxColumn', false));
    }

    public function testOpAggregationFunctionMIN()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('MIN(`score`)', $adapterMysql->opAggregationFunction(AggregationFunction::min, 'score', null, false));
        $this->assertEquals('MIN(`score`) as `min_score`', $adapterMysql->opAggregationFunction(AggregationFunction::min, 'score', 'minScore', false));
        $this->assertEquals('MIN(DISTINCT `score`) as `min_score`', $adapterMysql->opAggregationFunction(AggregationFunction::min, 'score', 'minScore', true));
        $this->assertEquals('MIN(`table_name`.`column_name`) as `min_column`', $adapterMysql->opAggregationFunction(AggregationFunction::min, 'tableName.columnName', 'minColumn', false));
    }

    public function testOpAggregationFunctionWithSubquery()
    {
        $queryMockOne = $this->createMock(Query::class);
        $queryMockOne->expects($this->once())
                ->method('getCommandToExecute')
                ->willReturn('SELECT amount FROM orders');
        $queryMockTwo = $this->createMock(Query::class);
        $queryMockTwo->expects($this->once())
                ->method('getCommandToExecute')
                ->willReturn('SELECT amount FROM orders');
        $queryMockThree = $this->createMock(Query::class);
        $queryMockThree->expects($this->once())
                ->method('getCommandToExecute')
                ->willReturn('SELECT score FROM users');
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('AVG((SELECT amount FROM orders))', $adapterMysql->opAggregationFunction(AggregationFunction::avg, $queryMockOne, null, false));
        $this->assertEquals('SUM((SELECT amount FROM orders)) as `total`', $adapterMysql->opAggregationFunction(AggregationFunction::sum, $queryMockTwo, 'total', false));
        $this->assertEquals('MAX(DISTINCT (SELECT score FROM users)) as `max_score`', $adapterMysql->opAggregationFunction(AggregationFunction::max, $queryMockThree, 'maxScore', true));
    }

    public function testOpSubquery()
    {
        $queryMock = $this->createStub(Query::class);
        $queryMock->method('getCommandToExecute')
                ->willReturn('subquery');
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('(subquery)', $adapterMysql->opSubquery($queryMock));
        $this->assertEquals('(subquery) as `alias`', $adapterMysql->opSubquery($queryMock, 'alias'));
    }

    public function testOpFulltextIndexWithNaturalLanguageMode(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->opFulltextIndex(
            ['columnOne'],
            Placeholder::placeholder,
            TextSearchMode::inNaturaLanguageMode,
            null
        );

        $this->assertStringContainsString('MATCH', $result);
        $this->assertStringContainsString('IN NATURAL LANGUAGE MODE', $result);
        $this->assertStringContainsString('_relevance', $result);
    }

    public function testOpFulltextIndexWithBooleanMode(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->opFulltextIndex(
            ['columnOne'],
            Placeholder::placeholder,
            TextSearchMode::inBooleanMode,
            null
        );

        $this->assertStringContainsString('MATCH', $result);
        $this->assertStringContainsString('IN BOOLEAN MODE', $result);
        $this->assertStringContainsString('_relevance', $result);
    }

    public function testOpFulltextIndexWithQueryExpansion(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->opFulltextIndex(
            ['columnOne'],
            Placeholder::placeholder,
            TextSearchMode::withQueryExpansion,
            null
        );

        $this->assertStringContainsString('MATCH', $result);
        $this->assertStringContainsString('WITH QUERY EXPANSION', $result);
        $this->assertStringContainsString('_relevance', $result);
    }

    public function testOpFulltextIndexWithColumnAlias(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->opFulltextIndex(
            ['columnOne'],
            Placeholder::placeholder,
            TextSearchMode::inNaturaLanguageMode,
            'myRelevance'
        );

        $this->assertStringContainsString('as myRelevance', $result);
        $this->assertStringNotContainsString('_relevance', $result);
    }

    public function testOpFulltextIndexWithMultipleColumns(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->opFulltextIndex(
            ['columnOne', 'columnTwo'],
            Placeholder::placeholder,
            TextSearchMode::inNaturaLanguageMode,
            null
        );

        $this->assertStringContainsString('`column_one`', $result);
        $this->assertStringContainsString('`column_two`', $result);
    }

    public function testFulltextConditionSintaxWithNaturalLanguageMode(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->fulltextConditionSintax(
            ['columnOne'],
            Placeholder::placeholder,
            TextSearchMode::inNaturaLanguageMode
        );

        $this->assertStringContainsString('MATCH', $result);
        $this->assertStringContainsString('AGAINST', $result);
        $this->assertStringContainsString('IN NATURAL LANGUAGE MODE', $result);
    }

    public function testFulltextConditionSintaxWithBooleanMode(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->fulltextConditionSintax(
            ['columnOne'],
            Placeholder::placeholder,
            TextSearchMode::inBooleanMode
        );

        $this->assertStringContainsString('IN BOOLEAN MODE', $result);
    }

    public function testFulltextConditionSintaxWithQueryExpansion(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->fulltextConditionSintax(
            ['columnOne'],
            Placeholder::placeholder,
            TextSearchMode::withQueryExpansion
        );

        $this->assertStringContainsString('WITH QUERY EXPANSION', $result);
    }

    public function testFulltextConditionSintaxWithExplicitValue(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->fulltextConditionSintax(
            ['columnOne'],
            'searchTerm',
            TextSearchMode::inNaturaLanguageMode
        );

        $this->assertStringContainsString('MATCH', $result);
        $this->assertStringContainsString('AGAINST', $result);
        $this->assertStringContainsString('searchTerm', $result);
    }

    public function testFulltextConditionSintaxWithMultipleColumns(): void
    {
        $adapterMysql = new AdapterMysql();
        $result = $adapterMysql->fulltextConditionSintax(
            ['columnOne', 'columnTwo'],
            Placeholder::placeholder,
            TextSearchMode::inNaturaLanguageMode
        );

        $this->assertStringContainsString('`column_one`', $result);
        $this->assertStringContainsString('`column_two`', $result);
    }

    public function testEscapeJsonPath()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('?', $adapterMysql->escapeJsonPath(Placeholder::placeholder));
        $this->assertEquals("'$'", $adapterMysql->escapeJsonPath('$'));
        $this->assertEquals("'$.color'", $adapterMysql->escapeJsonPath('$.color'));
        $this->assertEquals("'$.sizes[0].label_text'", $adapterMysql->escapeJsonPath('$.sizes[0].label_text'));
    }

    public function testEscapeJsonPathWithInvalidPath()
    {
        $adapterMysql = new AdapterMysql();
        foreach (['color', '$.', '$.1color', "$.color' OR '1'='1", '$."two words"', '$.*', '$[*]', '$**.color', '$.color[-1]'] as $invalidPath) {
            try {
                $adapterMysql->escapeJsonPath($invalidPath);
                $this->fail('Invalid JSON path accepted: ' . $invalidPath);
            } catch (AdapterException $exception) {
                $this->assertStringContainsString('Invalid JSON path', $exception->getMessage());
            }
        }
    }

    public function testOpJsonExtract()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals("JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.color' ) )", $adapterMysql->opJsonExtract('attributes', '$.color', JsonValueType::string));
        $this->assertEquals("CAST( JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.quantity' ) ) AS SIGNED )", $adapterMysql->opJsonExtract('attributes', '$.quantity', JsonValueType::integer));
        $this->assertEquals("CAST( JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.price' ) ) AS DECIMAL(65,30) )", $adapterMysql->opJsonExtract('attributes', '$.price', JsonValueType::decimal));
        $this->assertEquals("( JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.onSale' ) ) = 'true' )", $adapterMysql->opJsonExtract('attributes', '$.onSale', JsonValueType::boolean));
        $this->assertEquals("JSON_EXTRACT( `attributes`, '$.tags' )", $adapterMysql->opJsonExtract('attributes', '$.tags', JsonValueType::json));
        $this->assertEquals("JSON_UNQUOTE( JSON_EXTRACT( `product_attributes`, ? ) )", $adapterMysql->opJsonExtract('productAttributes', Placeholder::placeholder, JsonValueType::string));
        $this->assertEquals("JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.color' ) ) as `main_color`", $adapterMysql->opJsonExtract('attributes', '$.color', JsonValueType::string, 'mainColor'));
    }

    public function testOpJsonCondition()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals("JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.color' ) ) = ?", $adapterMysql->opJsonCondition('attributes', '$.color', ComparisonOperator::equal, Placeholder::placeholder, JsonValueType::string));
        $this->assertEquals("CAST( JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.price' ) ) AS DECIMAL(65,30) ) > ?", $adapterMysql->opJsonCondition('attributes', '$.price', ComparisonOperator::greater, Placeholder::placeholder, JsonValueType::decimal));
        $this->assertEquals("( JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.onSale' ) ) = 'true' ) = ?", $adapterMysql->opJsonCondition('attributes', '$.onSale', ComparisonOperator::equal, Placeholder::placeholder, JsonValueType::boolean));
        $this->assertEquals("JSON_UNQUOTE( JSON_EXTRACT( `attributes`, ? ) ) = ?", $adapterMysql->opJsonCondition('attributes', Placeholder::placeholder, ComparisonOperator::equal, Placeholder::placeholder, JsonValueType::string));
        $this->assertEquals("JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.discount' ) ) IS NULL ", $adapterMysql->opJsonCondition('attributes', '$.discount', ComparisonOperator::isNull, Placeholder::placeholder, JsonValueType::string));
    }

    public function testOpJsonConditionWithJsonValueType()
    {
        $this->expectException(AdapterException::class);
        $adapterMysql = new AdapterMysql();
        $adapterMysql->opJsonCondition('attributes', '$.tags', ComparisonOperator::equal, Placeholder::placeholder, JsonValueType::json);
    }

    public function testOpJsonContains()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals("JSON_CONTAINS( `attributes`, JSON_QUOTE( ? ), '$.tags' )", $adapterMysql->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::string, '$.tags'));
        $this->assertEquals("JSON_CONTAINS( `attributes`, CAST( ? AS CHAR ), '$.sizes' )", $adapterMysql->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::integer, '$.sizes'));
        $this->assertEquals("JSON_CONTAINS( `attributes`, CAST( ? AS CHAR ), '$.prices' )", $adapterMysql->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::decimal, '$.prices'));
        $this->assertEquals("JSON_CONTAINS( `attributes`, IF( ?, 'true', 'false' ), '$.flags' )", $adapterMysql->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::boolean, '$.flags'));
        $this->assertEquals("JSON_CONTAINS( `attributes`, ? )", $adapterMysql->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::json));
        $this->assertEquals("JSON_CONTAINS( `attributes`, ?, ? )", $adapterMysql->opJsonContains('attributes', Placeholder::placeholder, JsonValueType::json, Placeholder::placeholder));
    }

    public function testOpJsonContainsPath()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals("JSON_CONTAINS_PATH( `attributes`, 'one', '$.discount' )", $adapterMysql->opJsonContainsPath('attributes', '$.discount'));
        $this->assertEquals("JSON_CONTAINS_PATH( `attributes`, 'one', ? )", $adapterMysql->opJsonContainsPath('attributes', Placeholder::placeholder));
    }

    public function testOpJsonIsNull()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals("CAST( JSON_TYPE( JSON_EXTRACT( `attributes`, '$.discount' ) ) AS BINARY ) = 'NULL'", $adapterMysql->opJsonIsNull('attributes', '$.discount'));
        $this->assertEquals("CAST( JSON_TYPE( JSON_EXTRACT( `attributes`, ? ) ) AS BINARY ) = 'NULL'", $adapterMysql->opJsonIsNull('attributes', Placeholder::placeholder));
    }

    public function testParseSelect()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('SELECT * FROM `table_name` WHERE `table_name`.`id` = 1 ', $adapterMysql->parseSelect(false, ['*'], '`table_name`', ['`table_name`.`id` = 1'], [], [], [], 0, 0));
        $this->assertEquals('SELECT DISTINCT `table_name`.`column_name_one`,`table_name`.`column_name_two` FROM `table_name` WHERE `table_name`.`id` = 1 GROUP BY `table_name`.`column_name_one` HAVING `value` ORDER BY `table_name`.`id` ASC LIMIT 10 OFFSET 1 ',
                $adapterMysql->parseSelect(true, ['`table_name`.`column_name_one`', '`table_name`.`column_name_two`'], '`table_name`', ['`table_name`.`id` = 1'], ['`table_name`.`column_name_one`'], ['`value`'], ['`table_name`.`id` ASC'], 1, 10));
    }

    public function testBuildJoinOnForeignKey()
    {
        $adapterMysql = new AdapterMysql();
        $joinMetadata = $adapterMysql->buildJoinOnForeignKey(JoinType::left, 'parentSelfReferencedSample', SelfReferencedSample::class, '`self_referenced_sample`');
        $this->assertSame('`parent_self_referenced_sample`', $joinMetadata['alias']);
        $this->assertSame('parentSelfReferencedSample', $joinMetadata['aliasPath']);
        $this->assertSame('`self_referenced_sample`.`parent_self_referenced_sample_id` = `parent_self_referenced_sample`.id', $joinMetadata['on']);
    }

    public function testBuildJoinedColumns()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertSame([
            '`parent_self_referenced_sample`.`id` AS parentSelfReferencedSample__id',
            '`parent_self_referenced_sample`.`parent_self_referenced_sample_id` AS parentSelfReferencedSample__parentSelfReferencedSample',
            '`parent_self_referenced_sample`.`base_sample_id` AS parentSelfReferencedSample__baseSample',
            '`parent_self_referenced_sample`.`text` AS parentSelfReferencedSample__text',
            '`parent_self_referenced_sample`.`nullable_text` AS parentSelfReferencedSample__nullableText',
                ], $adapterMysql->buildJoinedColumns('parentSelfReferencedSample', SelfReferencedSample::class));
    }

    public function testSelectWithJoinAndConditionsOnColumnsOfJoinedTable()
    {
        $adapterMysql = new AdapterMysql();
        $query = new Query($adapterMysql);
        $query->setTable(SelfReferencedSample::class)
                ->appendJoinOnForeignKey(JoinType::left, 'parentSelfReferencedSample', SelfReferencedSample::class)
                ->setWhere()
                ->appendCondition('id', ComparisonOperator::equal)
                ->appendAnd()
                ->appendCondition('parentSelfReferencedSample.text', ComparisonOperator::equal)
                ->close();
        $this->assertSame('SELECT `self_referenced_sample`.* FROM `self_referenced_sample` LEFT JOIN `self_referenced_sample` AS `parent_self_referenced_sample` ON `self_referenced_sample`.`parent_self_referenced_sample_id` = `parent_self_referenced_sample`.id WHERE `self_referenced_sample`.`id` = ? AND `parent_self_referenced_sample`.`text` = ? ', $query->getCommandToExecute());
    }

    public function testSelectWithInSubqueryCondition()
    {
        $adapterMysql = new AdapterMysql();
        $subquery = new Query($adapterMysql);
        $subquery->setTable(SelfReferencedSample::class)
                ->setColumn('parent_self_referenced_sample_id')
                ->setWhere()
                ->appendCondition('text', ComparisonOperator::like);
        $query = new Query($adapterMysql);
        $query->setTable(SelfReferencedSample::class)
                ->setWhere()
                ->appendCondition('id', ComparisonOperator::in, $subquery)
                ->close();
        $this->assertSame('SELECT `self_referenced_sample`.* FROM `self_referenced_sample` WHERE `self_referenced_sample`.`id` IN (SELECT `parent_self_referenced_sample_id` FROM `self_referenced_sample` WHERE `self_referenced_sample`.`text` LIKE ? ) ', $query->getCommandToExecute());
    }

    public function testSelectWithRegexConditions()
    {
        $adapterMysql = new AdapterMysql();
        $query = new Query($adapterMysql);
        $query->setTable(SelfReferencedSample::class)
                ->setWhere()
                ->appendCondition('text', ComparisonOperator::regex)
                ->appendAnd()
                ->appendCondition('text', ComparisonOperator::notRegex)
                ->close();
        $this->assertSame('SELECT `self_referenced_sample`.* FROM `self_referenced_sample` WHERE `self_referenced_sample`.`text` REGEXP ? AND `self_referenced_sample`.`text` NOT REGEXP ? ', $query->getCommandToExecute());
    }

    public function testSelectWithScalarSubqueryCondition()
    {
        $adapterMysql = new AdapterMysql();
        $subquery = new Query($adapterMysql);
        $subquery->setTable(SelfReferencedSample::class)
                ->setAVG('id');
        $query = new Query($adapterMysql);
        $query->setTable(SelfReferencedSample::class)
                ->setWhere()
                ->appendCondition('id', ComparisonOperator::greater, $subquery)
                ->close();
        $this->assertSame('SELECT `self_referenced_sample`.* FROM `self_referenced_sample` WHERE `self_referenced_sample`.`id` > (SELECT AVG(`id`) FROM `self_referenced_sample`  ) ', $query->getCommandToExecute());
    }

    public function testSelectWithExistsCondition()
    {
        $adapterMysql = new AdapterMysql();
        $subquery = new Query($adapterMysql);
        $subquery->setTable(SelfReferencedSample::class, 'son')
                ->setWhere()
                ->appendCondition('parentSelfReferencedSample', ComparisonOperator::equal, 'self_referenced_sample.id', true);
        $query = new Query($adapterMysql);
        $query->setTable(SelfReferencedSample::class)
                ->setWhere()
                ->appendNot()
                ->appendExistsCondition($subquery)
                ->close();
        $this->assertSame('SELECT `self_referenced_sample`.* FROM `self_referenced_sample` WHERE NOT EXISTS (SELECT `son`.* FROM `self_referenced_sample` as `son` WHERE `son`.`parent_self_referenced_sample_id` = self_referenced_sample.id ) ', $query->getCommandToExecute());
    }

    public function testSelectWithJoinOnSubquery()
    {
        $adapterMysql = new AdapterMysql();
        $subquery = new Query($adapterMysql);
        $subquery->setTable(SelfReferencedSample::class)
                ->setCount('')
                ->appendColumn('parent_self_referenced_sample_id')
                ->setGroupBy(['parent_self_referenced_sample_id']);
        $query = new Query($adapterMysql);
        $query->setTable(SelfReferencedSample::class)
                ->appendJoinOnSubquery(JoinType::inner, $subquery, 'sonCount', 'self_referenced_sample.id = son_count.parent_self_referenced_sample_id')
                ->setWhere()
                ->appendCondition('son_count._numrows', ComparisonOperator::greaterOrEqual)
                ->close();
        $this->assertSame('SELECT `self_referenced_sample`.* FROM `self_referenced_sample` INNER JOIN (SELECT COUNT(*) as _numrows,parent_self_referenced_sample_id FROM `self_referenced_sample`  GROUP BY `parent_self_referenced_sample_id` ) AS `son_count` ON self_referenced_sample.id = son_count.parent_self_referenced_sample_id WHERE `son_count`.`_numrows` >= ? ', $query->getCommandToExecute());
    }

    public function testSelectWithCrossJoin()
    {
        $adapterMysql = new AdapterMysql();
        $query = new Query($adapterMysql);
        $query->setTable('size')
                ->appendJoin(JoinType::cross, 'color', 'color', '')
                ->close();
        $this->assertSame('SELECT `size`.* FROM `size` CROSS JOIN `color` AS `color`  ', $query->getCommandToExecute());
    }

    public function testSelectWithTableAliasQualifiesWhereConditions()
    {
        $adapterMysql = new AdapterMysql();
        $query = new Query($adapterMysql);
        $query->setTable('event', 'parentEvent')
                ->setWhere()
                ->appendConditionOnEncryptedColumn('secret', 'secretInitializationVector', ComparisonOperator::equal)
                ->appendAnd()
                ->appendFulltextCondition(['title', 'body'])
                ->appendAnd()
                ->appendJsonCondition('attributes', '$.price', ComparisonOperator::greater)
                ->appendAnd()
                ->appendJsonContainsCondition('attributes', JsonValueType::string)
                ->appendAnd()
                ->appendJsonPathExistsCondition('attributes', '$.discount')
                ->appendAnd()
                ->appendJsonNullCondition('attributes', '$.discount')
                ->setGroupBy(['website'])
                ->setHaving()
                ->appendJsonCondition('attributes', '$.price', ComparisonOperator::greater)
                ->close();
        $this->assertSame("SELECT `parent_event`.* FROM `event` as `parent_event` WHERE "
                . "AES_DECRYPT( FROM_BASE64( `parent_event`.`secret` ), ?, UNHEX( HEX( `parent_event`.`secret_initialization_vector` ) ) ) = ? "
                . "AND MATCH (`parent_event`.`title`,`parent_event`.`body`) AGAINST (? IN NATURAL LANGUAGE MODE) "
                . "AND JSON_UNQUOTE( JSON_EXTRACT( `parent_event`.`attributes`, '$.price' ) ) > ? "
                . "AND JSON_CONTAINS( `parent_event`.`attributes`, JSON_QUOTE( ? ) ) "
                . "AND JSON_CONTAINS_PATH( `parent_event`.`attributes`, 'one', '$.discount' ) "
                . "AND CAST( JSON_TYPE( JSON_EXTRACT( `parent_event`.`attributes`, '$.discount' ) ) AS BINARY ) = 'NULL' "
                . "GROUP BY `website` HAVING JSON_UNQUOTE( JSON_EXTRACT( `attributes`, '$.price' ) ) > ? ", $query->getCommandToExecute());
    }

    public function testParseInsert()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('INSERT INTO `table_name` (`column_name_one`,`column_name_two`) VALUES (`valueOne`,`valueTwo`)', $adapterMysql->parseInsert('`table_name`', ['`column_name_one`', '`column_name_two`'], ['`valueOne`', '`valueTwo`']));
    }

    public function testParseUpdate()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('UPDATE `table_name` SET `column_name_one` = `valueOne`,`column_name_two` = `valueTwo` WHERE `table_name`.`id` = 1', $adapterMysql->parseUpdate('`table_name`', ['`column_name_one`', '`column_name_two`'], ['`valueOne`', '`valueTwo`'], ['`table_name`.`id` = 1']));
    }

    public function testParseDelete()
    {
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('DELETE FROM `table_name` WHERE `table_name`.`id` = 1', $adapterMysql->parseDelete('`table_name`', ['`table_name`.`id` = 1']));
    }

    public function testSelect()
    {
        $sismaDateTime = new SismaDateTime();
        $baseSample = new BaseSample();
        $baseSample->id = 1;
        $standardClass = new \stdClass();
        $pdoStatementMock = $this->createMock(\PDOStatement::class);
        $pdoStatementMock->method('execute');
        $matcher = $this->exactly(18);
        $pdoStatementMock->expects($matcher)
                ->method('bindParam')
                ->willReturnCallback(function ($key, $value, $type) use ($matcher, $sismaDateTime, $baseSample, $standardClass) {
                    switch ($matcher->numberOfInvocations()) {
                        case 18:
                            $this->assertEquals($key, '*');
                            break;
                        default :
                            $this->assertEquals($key, $matcher->numberOfInvocations());
                            break;
                    }
                    switch ($matcher->numberOfInvocations()) {
                        case 1 :
                        case 9:
                            $this->assertEquals($value, 1);
                            $this->assertEquals($type, \PDO::PARAM_INT);
                            break;
                        case 2 :
                        case 10:
                            $this->assertEquals($value, 1.1);
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 3 :
                        case 11:
                            $this->assertEquals($value, true);
                            $this->assertEquals($type, \PDO::PARAM_BOOL);
                            break;
                        case 4 :
                        case 12:
                            $this->assertEquals($value, 'string');
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 5 :
                        case 13:
                            $this->assertEquals($value, $sismaDateTime);
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 6 :
                        case 14:
                            $this->assertEquals($value, SampleType::one);
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 7 :
                        case 15:
                            $this->assertEquals($value, $baseSample);
                            $this->assertEquals($type, \PDO::PARAM_INT);
                            break;
                        case 8 :
                        case 16:
                            $this->assertEquals($value, null);
                            $this->assertEquals($type, \PDO::PARAM_NULL);
                            break;
                        case 17:
                            $this->assertEquals($value, $standardClass);
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 18:
                            $this->assertEquals($value, 'associativeIndexString');
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                    }
                    return true;
                });
        $this->connectionMock->method('prepare')
                ->willReturn($pdoStatementMock);
        $adapterMysql = new AdapterMysql();
        $bindValues = [
            0 => 1,
            1 => 1.1,
            2 => true,
            3 => 'string',
            4 => $sismaDateTime,
            5 => SampleType::one,
            6 => $baseSample,
            7 => null,
            8 => 1,
            9 => 1.1,
            10 => true,
            11 => 'string',
            12 => $sismaDateTime,
            13 => SampleType::one,
            14 => $baseSample,
            15 => null,
            16 => $standardClass,
            '*' => 'associativeIndexString',
        ];
        $bindTypes = [
            0 => DataType::typeInteger,
            1 => DataType::typeDecimal,
            2 => DataType::typeBoolean,
            3 => DataType::typeString,
            4 => DataType::typeDate,
            5 => DataType::typeEnumeration,
            6 => DataType::typeEntity,
            7 => DataType::typeNull,
        ];
        $this->assertInstanceOf(ResultSetMysql::class, $adapterMysql->select('', $bindValues, $bindTypes));
    }

    public function testSelectWithSismaJson()
    {
        $sismaJson = new SismaJson(['key' => 'value']);
        $pdoStatementMock = $this->createMock(\PDOStatement::class);
        $pdoStatementMock->method('execute');
        $matcher = $this->exactly(2);
        $pdoStatementMock->expects($matcher)
                ->method('bindParam')
                ->willReturnCallback(function ($key, $value, $type) use ($matcher) {
                    $this->assertEquals($key, $matcher->numberOfInvocations());
                    $this->assertEquals($type, \PDO::PARAM_STR);
                    return true;
                });
        $this->connectionMock->method('prepare')
                ->willReturn($pdoStatementMock);
        $adapterMysql = new AdapterMysql();
        $bindValues = [
            0 => '{"key":"value"}',
            1 => $sismaJson,
        ];
        $bindTypes = [
            0 => DataType::typeJson,
        ];
        $this->assertInstanceOf(ResultSetMysql::class, $adapterMysql->select('', $bindValues, $bindTypes));
    }

    public function testSelectWithBooleanBoundAsJson()
    {
        $this->expectException(AdapterException::class);
        $this->connectionMock->method('prepare')
                ->willReturn($this->createStub(\PDOStatement::class));
        $adapterMysql = new AdapterMysql();
        $adapterMysql->select('', [true], [DataType::typeJson]);
    }

    public function testSelectWithArrayBoundAsJson()
    {
        $this->expectException(AdapterException::class);
        $this->connectionMock->method('prepare')
                ->willReturn($this->createStub(\PDOStatement::class));
        $adapterMysql = new AdapterMysql();
        $adapterMysql->select('', [['key' => 'value']], [DataType::typeJson]);
    }

    public function testExecuteTrue()
    {
        $sismaDateTime = new SismaDateTime();
        $baseSample = new BaseSample();
        $baseSample->id = 1;
        $standardClass = new \stdClass();
        $pdoStatementMock = $this->createMock(\PDOStatement::class);
        $pdoStatementMock->method('execute')
                ->willReturn(true);
        $matcher = $this->exactly(18);
        $pdoStatementMock->expects($matcher)
                ->method('bindParam')
                ->willReturnCallback(function ($key, $value, $type) use ($matcher, $sismaDateTime, $baseSample, $standardClass) {
                    switch ($matcher->numberOfInvocations()) {
                        case 18:
                            $this->assertEquals($key, '*');
                            break;
                        default :
                            $this->assertEquals($key, $matcher->numberOfInvocations());
                            break;
                    }
                    switch ($matcher->numberOfInvocations()) {
                        case 1 :
                        case 9:
                            $this->assertEquals($value, 1);
                            $this->assertEquals($type, \PDO::PARAM_INT);
                            break;
                        case 2 :
                        case 10:
                            $this->assertEquals($value, 1.1);
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 3 :
                        case 11:
                            $this->assertEquals($value, true);
                            $this->assertEquals($type, \PDO::PARAM_BOOL);
                            break;
                        case 4 :
                        case 12:
                            $this->assertEquals($value, 'string');
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 5 :
                        case 13:
                            $this->assertEquals($value, $sismaDateTime);
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 6 :
                        case 14:
                            $this->assertEquals($value, SampleType::one);
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 7 :
                        case 15:
                            $this->assertEquals($value, $baseSample);
                            $this->assertEquals($type, \PDO::PARAM_INT);
                            break;
                        case 8 :
                        case 16:
                            $this->assertEquals($value, null);
                            $this->assertEquals($type, \PDO::PARAM_NULL);
                            break;
                        case 17:
                            $this->assertEquals($value, $standardClass);
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                        case 18:
                            $this->assertEquals($value, 'associativeIndexString');
                            $this->assertEquals($type, \PDO::PARAM_STR);
                            break;
                    }
                    return true;
                });
        $this->connectionMock->method('prepare')
                ->willReturn($pdoStatementMock);
        $adapterMysql = new AdapterMysql();
        $bindValues = [
            0 => 1,
            1 => 1.1,
            2 => true,
            3 => 'string',
            4 => $sismaDateTime,
            5 => SampleType::one,
            6 => $baseSample,
            7 => null,
            8 => 1,
            9 => 1.1,
            10 => true,
            11 => 'string',
            12 => $sismaDateTime,
            13 => SampleType::one,
            14 => $baseSample,
            15 => null,
            16 => $standardClass,
            '*' => 'associativeIndexString',
        ];
        $bindTypes = [
            0 => DataType::typeInteger,
            1 => DataType::typeDecimal,
            2 => DataType::typeBoolean,
            3 => DataType::typeString,
            4 => DataType::typeDate,
            5 => DataType::typeEnumeration,
            6 => DataType::typeEntity,
            7 => DataType::typeNull,
        ];
        $this->assertTrue($adapterMysql->execute('', $bindValues, $bindTypes));
    }

    public function testExecute()
    {
        $this->expectException(AdapterException::class);
        $pdoStatementMock = $this->createStub(\PDOStatement::class);
        $pdoStatementMock->method('execute')
                ->willReturn(false);
        $pdoStatementMock->method('errorInfo')
                ->willReturn(['error', '000', 'message']);
        $this->connectionMock->method('prepare')
                ->willReturn($pdoStatementMock);
        $adapterMysql = new AdapterMysql();
        $adapterMysql->execute('');
    }

    public function testLastInsertId()
    {
        $connectionMock = $this->createMock(\PDO::class);
        $connectionMock->expects($this->once())
                ->method('lastInsertId')
                ->willReturn('1');
        AdapterMysql::setConnection($connectionMock);
        $adapterMysql = new AdapterMysql();
        $this->assertSame(1, $adapterMysql->lastInsertId());
    }

    public function testLastInsertIdWithoutConnection()
    {
        $adapterMysql = $this->createAdapterWithUnavailableConnection();
        $this->expectException(AdapterException::class);
        $adapterMysql->lastInsertId();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidLastInsertIdProvider')]
    public function testInvalidLastInsertId(string|false $lastInsertId)
    {
        $connectionStub = $this->createStub(\PDO::class);
        $connectionStub->method('lastInsertId')
                ->willReturn($lastInsertId);
        AdapterMysql::setConnection($connectionStub);
        $adapterMysql = new AdapterMysql();
        $this->expectException(AdapterException::class);
        $adapterMysql->lastInsertId();
    }

    public static function invalidLastInsertIdProvider(): array
    {
        return [
            'no auto increment' => ['0'],
            'unsupported by driver' => [false],
            'beyond integer range' => ['18446744073709551615'],
        ];
    }

    public function testBeginTransaction()
    {
        $connectionMock = $this->createMock(\PDO::class);
        $connectionMock->expects($this->once())
                ->method('beginTransaction')
                ->willReturn(true);
        AdapterMysql::setConnection($connectionMock);
        $adapterMysql = new AdapterMysql();
        $this->assertTrue($adapterMysql->beginTransaction());
        $adapterMysql = $this->createAdapterWithUnavailableConnection();
        $this->assertfalse($adapterMysql->beginTransaction());
    }

    public function testCommittTransaction()
    {
        $connectionMock = $this->createMock(\PDO::class);
        $connectionMock->expects($this->once())
                ->method('commit')
                ->willReturn(true);
        AdapterMysql::setConnection($connectionMock);
        $adapterMysql = new AdapterMysql();
        $this->assertTrue($adapterMysql->commitTransaction());
        $adapterMysql = $this->createAdapterWithUnavailableConnection();
        $this->assertFalse($adapterMysql->commitTransaction());
    }

    public function testRollbackTransaction()
    {
        $connectionMock = $this->createMock(\PDO::class);
        $connectionMock->expects($this->once())
                ->method('rollBack')
                ->willReturn(true);
        AdapterMysql::setConnection($connectionMock);
        $adapterMysql = new AdapterMysql();
        $this->assertTrue($adapterMysql->rollbackTransaction());
        $adapterMysql = $this->createAdapterWithUnavailableConnection();
        $this->assertFalse($adapterMysql->rollbackTransaction());
    }

    public function testGetLastErrorMsg()
    {
        $connectionMock = $this->createMock(\PDO::class);
        $connectionMock->expects($this->once())
                ->method('errorInfo')
                ->willReturn(['error message']);
        AdapterMysql::setConnection($connectionMock);
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('error message', $adapterMysql->getLastErrorMsg());
        $adapterMysql = $this->createAdapterWithUnavailableConnection();
        $this->assertEquals('', $adapterMysql->getLastErrorMsg());
    }

    public function testGetLastErrorCode()
    {
        $connectionMock = $this->createMock(\PDO::class);
        $connectionMock->expects($this->once())
                ->method('errorCode')
                ->willReturn('code');
        AdapterMysql::setConnection($connectionMock);
        $adapterMysql = new AdapterMysql();
        $this->assertEquals('code', $adapterMysql->getLastErrorCode());
        $adapterMysql = $this->createAdapterWithUnavailableConnection();
        $this->assertSame('-1', $adapterMysql->getLastErrorCode());
    }

    public function testGetLastErrorCodeBeforeAnyOperation()
    {
        $connectionMock = $this->createStub(\PDO::class);
        $connectionMock->method('errorCode')
                ->willReturn(null);
        AdapterMysql::setConnection($connectionMock);
        $adapterMysql = new AdapterMysql();
        $this->assertSame('', $adapterMysql->getLastErrorCode());
    }

    public function testCloseReleasesConnection()
    {
        $adapterMysql = new AdapterMysql();
        $adapterMysql->close();
        $this->assertSame('-1', $adapterMysql->getLastErrorCode());
    }

    public function testOperationAfterCloseReconnects()
    {
        $connectionStub = $this->createStub(\PDO::class);
        $connectionStub->method('beginTransaction')
                ->willReturn(true);
        $adapterMysql = $this->createAdapterConnectingTo($connectionStub);
        $this->assertTrue($adapterMysql->beginTransaction());
        $adapterMysql->close();
        $this->assertTrue($adapterMysql->beginTransaction());
        $this->assertSame(2, $adapterMysql->openedConnections);
    }

    public function testOperationAfterCloseByAnotherAdapterReconnects()
    {
        $connectionStub = $this->createStub(\PDO::class);
        $connectionStub->method('beginTransaction')
                ->willReturn(true);
        $closingAdapter = $this->createAdapterConnectingTo($connectionStub);
        $otherAdapter = $this->createAdapterConnectingTo($connectionStub);
        $this->assertTrue($closingAdapter->beginTransaction());
        $this->assertTrue($otherAdapter->beginTransaction());
        $closingAdapter->close();
        $this->assertTrue($otherAdapter->beginTransaction());
        $this->assertSame(2, $otherAdapter->openedConnections);
    }

    public function testConnectionIsSeparatedFromOtherAdapters()
    {
        $connectionMock = $this->createMock(\PDO::class);
        $connectionMock->expects($this->once())
                ->method('beginTransaction')
                ->willReturn(true);
        AdapterMysql::setConnection($connectionMock);
        BaseAdapter::setConnection(null);
        $adapterMysql = new AdapterMysql();
        $this->assertTrue($adapterMysql->beginTransaction());
    }

    public function testDatabasePasswordIsHiddenFromConnectionExceptionTrace()
    {
        AdapterMysql::setConnection(null);
        $adapterMysql = AdapterMysql::create(AdapterMysql::class, ['hostname' => '127.0.0.1', 'port' => 1, 'password' => 'database-password']);
        $previousIgnoreArgs = ini_set('zend.exception_ignore_args', '0');
        try {
            $adapterMysql->select('SELECT 1');
            $this->fail('Expected PDOException');
        } catch (\PDOException $exception) {
            $arguments = array_merge(...array_map(fn(array $call) => $call['args'] ?? [], array_slice($exception->getTrace(), 0, 3)));
        } finally {
            ini_set('zend.exception_ignore_args', $previousIgnoreArgs);
        }
        $this->assertNotEmpty($arguments);
        $this->assertStringNotContainsString('database-password', print_r($arguments, true));
    }

    public function testExtractDriverOptionsKeepsOnlyPdoAttributes()
    {
        $extractDriverOptions = new \ReflectionMethod(AdapterMysql::class, 'extractDriverOptions');
        $options = ['hostname' => 'localhost', 'password' => 'database-password', \PDO::ATTR_TIMEOUT => 5];
        $this->assertSame([\PDO::ATTR_TIMEOUT => 5], $extractDriverOptions->invoke(new AdapterMysql(), $options));
    }

    public function testParseCreateTable(): void
    {
        $table = new TableDefinition('sample', 'id', [
            new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: true),
            new ColumnDefinition('views', ColumnType::integer, hasDefault: true, default: 0),
            new ColumnDefinition('title', ColumnType::string, length: 100, hasDefault: true, default: "It's a \\sample"),
            new ColumnDefinition('body', ColumnType::text, true, hasDefault: true, default: 'empty'),
            new ColumnDefinition('price', ColumnType::decimal, precision: 10, scale: 2, hasDefault: true, default: 9.99),
            new ColumnDefinition('rating', ColumnType::double),
            new ColumnDefinition('published', ColumnType::boolean, hasDefault: true, default: false),
            new ColumnDefinition('sample_type', ColumnType::enumeration, enumerationValues: ['O', 'T'], hasDefault: true, default: 'O'),
            new ColumnDefinition('published_on', ColumnType::date, true),
            new ColumnDefinition('published_at', ColumnType::datetime, true),
            new ColumnDefinition('start_time', ColumnType::time, true),
            new ColumnDefinition('metadata', ColumnType::json, true),
            new ColumnDefinition('secret_initialization_vector', ColumnType::binary, true, length: 16),
                ], [], [
            new IndexDefinition('sample_title_unique', ['title' => Indexing::asc], unique: true),
            new IndexDefinition('sample_sample_type_published_at_index', ['sample_type' => Indexing::asc, 'published_at' => Indexing::desc]),
            new IndexDefinition('sample_title_body_text', ['title' => Indexing::asc, 'body' => Indexing::asc], text: true),
                ], 'utf8mb4', 'utf8mb4_unicode_ci');

        $this->assertSame("CREATE TABLE IF NOT EXISTS `sample` (\n" .
                "    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,\n" .
                "    `views` INT NOT NULL DEFAULT 0,\n" .
                "    `title` VARCHAR(100) NOT NULL DEFAULT 'It''s a \\\\sample',\n" .
                "    `body` TEXT NULL DEFAULT ('empty'),\n" .
                "    `price` DECIMAL(10,2) NOT NULL DEFAULT 9.99,\n" .
                "    `rating` DOUBLE NOT NULL,\n" .
                "    `published` TINYINT(1) NOT NULL DEFAULT 0,\n" .
                "    `sample_type` ENUM('O', 'T') NOT NULL DEFAULT 'O',\n" .
                "    `published_on` DATE NULL,\n" .
                "    `published_at` DATETIME NULL,\n" .
                "    `start_time` TIME NULL,\n" .
                "    `metadata` JSON NULL,\n" .
                "    `secret_initialization_vector` VARBINARY(16) NULL,\n" .
                "    PRIMARY KEY (`id`),\n" .
                "    UNIQUE INDEX `sample_title_unique` (`title` ASC),\n" .
                "    INDEX `sample_sample_type_published_at_index` (`sample_type` ASC, `published_at` DESC),\n" .
                "    FULLTEXT INDEX `sample_title_body_text` (`title`, `body`)\n" .
                ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", (new AdapterMysql())->parseCreateTable($table));
    }

    public function testParseCreateTableStoresBlobColumnsAsLongBlob(): void
    {
        $table = new TableDefinition('sample', 'id', [
            new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: true),
            new ColumnDefinition('file', ColumnType::blob, true),
                ], [], [], 'utf8mb4', 'utf8mb4_unicode_ci');

        $this->assertStringContainsString("    `file` LONGBLOB NULL,\n", (new AdapterMysql())->parseCreateTable($table));
    }

    public function testParseCreateTableShortensIndexNamesLongerThanMysqlLimit(): void
    {
        $longIndexName = str_repeat('long_index_name_', 5);
        $table = new TableDefinition('sample', 'id', [
            new ColumnDefinition('id', ColumnType::integer, autoIncrement: true),
            new ColumnDefinition('title', ColumnType::string, length: 255),
                ], [], [new IndexDefinition($longIndexName, ['title' => Indexing::asc])], 'utf8mb4', 'utf8mb4_unicode_ci');

        $shortenedIndexName = substr($longIndexName, 0, 55) . '_' . substr(md5($longIndexName), 0, 8);

        $this->assertSame(64, strlen($shortenedIndexName));
        $this->assertStringContainsString('INDEX `' . $shortenedIndexName . '` (`title` ASC)', (new AdapterMysql())->parseCreateTable($table));
    }

    public function testParseAddForeignKey(): void
    {
        $table = new TableDefinition('base_sample', 'id', [], [], [], 'utf8mb4', 'utf8mb4_unicode_ci');
        $foreignKey = new ForeignKeyDefinition('fk_base_sample_referenced_sample_id', 'referenced_sample_id', 'referenced_sample', 'id');

        $this->assertSame('ALTER TABLE `base_sample` ADD CONSTRAINT `fk_base_sample_referenced_sample_id` FOREIGN KEY (`referenced_sample_id`) REFERENCES `referenced_sample` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE', (new AdapterMysql())->parseAddForeignKey($table->name, $foreignKey));
    }

    public function testParseAddForeignKeyWithCustomRules(): void
    {
        $foreignKey = new ForeignKeyDefinition('legacy_parent', 'parent_id', 'parent', 'id', ForeignKeyAction::setNull, ForeignKeyAction::noAction);

        $this->assertSame('ALTER TABLE `child` ADD CONSTRAINT `legacy_parent` FOREIGN KEY (`parent_id`) REFERENCES `parent` (`id`) ON DELETE SET NULL ON UPDATE NO ACTION', (new AdapterMysql())->parseAddForeignKey('child', $foreignKey));
    }

    public function testParseAlterTableStatements(): void
    {
        $adapter = new AdapterMysql();
        $column = new ColumnDefinition('title', ColumnType::string, true, length: 100, hasDefault: true, default: 'x');

        $this->assertSame('ALTER TABLE `sample` DROP FOREIGN KEY `legacy_parent`', $adapter->parseDropForeignKey('sample', 'legacy_parent'));
        $this->assertSame("ALTER TABLE `sample` ADD COLUMN `title` VARCHAR(100) NULL DEFAULT 'x' AFTER `id`", $adapter->parseAddColumn('sample', $column, 'id'));
        $this->assertSame("ALTER TABLE `sample` ADD COLUMN `title` VARCHAR(100) NULL DEFAULT 'x' FIRST", $adapter->parseAddColumn('sample', $column, null));
        $this->assertSame("ALTER TABLE `sample` MODIFY COLUMN `title` VARCHAR(100) NULL DEFAULT 'x'", $adapter->parseModifyColumn('sample', $column));
        $this->assertSame('ALTER TABLE `sample` DROP COLUMN `legacy`', $adapter->parseDropColumn('sample', 'legacy'));
        $this->assertSame('ALTER TABLE `sample` ADD UNIQUE INDEX `sample_title_unique` (`title` ASC)', $adapter->parseAddIndex('sample', new IndexDefinition('sample_title_unique', ['title' => Indexing::asc], unique: true)));
        $this->assertSame('ALTER TABLE `sample` DROP INDEX `idx_title`', $adapter->parseDropIndex('sample', 'idx_title'));
    }

    public function testShortenIdentifierKeepsShortNames(): void
    {
        $adapter = new AdapterMysql();
        $longName = str_repeat('a', 70);

        $this->assertSame('short_name', $adapter->shortenIdentifier('short_name'));
        $this->assertSame(64, strlen($adapter->shortenIdentifier($longName)));
        $this->assertSame($adapter->shortenIdentifier($longName), $adapter->shortenIdentifier($adapter->shortenIdentifier($longName)));
    }

    public function testTableExistsQueriesInformationSchema(): void
    {
        $statementMock = $this->createMock(\PDOStatement::class);
        $statementMock->expects($this->exactly(2))
                ->method('bindParam')
                ->with(1, 'base_sample', \PDO::PARAM_STR);
        $statementMock->method('rowCount')->willReturnOnConsecutiveCalls(1, 1, 0, 0);
        $connectionMock = $this->createMock(\PDO::class);
        $connectionMock->expects($this->exactly(2))
                ->method('prepare')
                ->with('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?')
                ->willReturn($statementMock);
        $adapter = $this->createAdapterConnectingTo($connectionMock);

        $this->assertTrue($adapter->tableExists('base_sample'));
        $this->assertFalse($adapter->tableExists('base_sample'));
    }

    private function createAdapterWithUnavailableConnection(): AdapterMysql
    {
        AdapterMysql::setConnection(null);
        return new class extends AdapterMysql {

            #[\Override]
            public function connect(array $options = []): void
            {
            }
        };
    }

    private function createAdapterConnectingTo(\PDO $connection): AdapterMysql
    {
        AdapterMysql::setConnection(null);
        return new class($connection) extends AdapterMysql {

            public int $openedConnections = 0;

            public function __construct(private \PDO $connectionToOpen)
            {
                parent::__construct();
            }

            #[\Override]
            public function connect(array $options = []): void
            {
                $this->openedConnections++;
                self::setConnection($this->connectionToOpen);
            }
        };
    }
}
