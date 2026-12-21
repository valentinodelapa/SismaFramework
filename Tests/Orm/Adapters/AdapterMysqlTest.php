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
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\Enumerations\JoinType;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\Enumerations\TextSearchMode;
use SismaFramework\Orm\Exceptions\AdapterException;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Orm\HelperClasses\Query;
use SismaFramework\Orm\ResultSets\ResultSetMysql;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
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
                    ['defaultAdapterType', AdapterType::mysql],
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
                ->appendCondition('price', ComparisonOperator::greater)
                ->setGroupBy(['website'])
                ->setHaving()
                ->appendCondition('price', ComparisonOperator::greater)
                ->close();
        $this->assertSame("SELECT `parent_event`.* FROM `event` as `parent_event` WHERE "
                . "AES_DECRYPT( FROM_BASE64( `parent_event`.`secret` ), ?, UNHEX( HEX( `parent_event`.`secret_initialization_vector` ) ) ) = ? "
                . "AND MATCH (`parent_event`.`title`,`parent_event`.`body`) AGAINST (? IN NATURAL LANGUAGE MODE) "
                . "AND `parent_event`.`price` > ? "
                . "GROUP BY `website` HAVING `price` > ? ", $query->getCommandToExecute());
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
}
