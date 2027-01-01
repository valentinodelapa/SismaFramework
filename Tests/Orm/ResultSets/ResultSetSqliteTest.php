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

namespace SismaFramework\Tests\Orm\ResultSets;

use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Orm\Adapters\AdapterSqlite;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\Enumerations\JoinType;
use SismaFramework\Orm\ExtendedClasses\StandardEntity;
use SismaFramework\Orm\ResultSets\ResultSetSqlite;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Entities\SelfReferencedSample;

/**
 * @author Valentino de Lapa
 */
class ResultSetSqliteTest extends TestCase
{

    private Config $configStub;

    #[\Override]
    public function setUp(): void
    {
        $this->configStub = $this->createStub(Config::class);
        $this->configStub->method('__get')
                ->willReturnMap([
                    ['defaultPrimaryKeyPropertyName', 'id'],
                    ['developmentEnvironment', true],
                    ['encryptionPassphrase', 'encryption-key'],
                    ['encryptedPropertyInitializationVectorSuffix', 'InitializationVector'],
                    ['encryptionAlgorithm', 'AES-256-CBC'],
                    ['initializationVectorBytes', 16],
                    ['ormCache', true],
        ]);
        $this->configStub->method('__isset')
                ->willReturnMap([
                    ['encryptionPassphrase', true],
        ]);
        Config::setInstance($this->configStub);
        $baseAdapterStub = $this->createStub(BaseAdapter::class);
        BaseAdapter::setDefault($baseAdapterStub);
    }

    private function createResultSet(array $rows): ResultSetSqlite
    {
        $statementStub = $this->createStub(\PDOStatement::class);
        $statementStub->method('fetchAll')
                ->willReturn($rows);
        return new ResultSetSqlite($statementStub);
    }

    private function createRow(array $values): \stdClass
    {
        $row = new \stdClass();
        foreach ($values as $column => $value) {
            $row->$column = $value;
        }
        return $row;
    }

    public function testNumRows()
    {
        $resultSetSqlite = $this->createResultSet([
            $this->createRow(['id' => 1]),
            $this->createRow(['id' => 2]),
            $this->createRow(['id' => 3]),
        ]);
        $this->assertSame(3, $resultSetSqlite->numRows());
    }

    public function testFetchWithNoRows()
    {
        $resultSetSqlite = $this->createResultSet([]);
        $this->assertSame(0, $resultSetSqlite->numRows());
        $this->assertFalse($resultSetSqlite->valid());
        $this->assertNull($resultSetSqlite->fetch());
    }

    public function testFetchWithRelease()
    {
        $resultSetSqlite = $this->createResultSet([$this->createRow(['id' => 1, 'name' => 'name'])]);
        $this->assertSame(1, $resultSetSqlite->numRows());
        $resultSetSqlite->release();
        $this->assertSame(0, $resultSetSqlite->numRows());
        $this->assertFalse($resultSetSqlite->valid());
        $this->assertNull($resultSetSqlite->fetch());
    }

    public function testFetchWithStandardEntity()
    {
        $resultSetSqlite = $this->createResultSet([$this->createRow(['id' => 1, 'name' => 'name'])]);
        $this->assertTrue($resultSetSqlite->valid());
        $this->assertEquals(0, $resultSetSqlite->key());
        $standardEntity = $resultSetSqlite->fetch();
        $this->assertInstanceOf(StandardEntity::class, $standardEntity);
        $this->assertSame(1, $standardEntity->id);
        $this->assertSame('name', $standardEntity->name);
        $this->assertFalse($resultSetSqlite->valid());
        $this->assertEquals(1, $resultSetSqlite->key());
        $this->assertNull($resultSetSqlite->fetch());
    }

    public function testFetchWithBaseEntity()
    {
        $resultSetSqlite = $this->createResultSet([$this->createRow(['id' => 1, 'stringWithoutInitialization' => 'name'])]);
        $resultSetSqlite->setReturnType(BaseSample::class);
        $this->assertTrue($resultSetSqlite->valid());
        $this->assertEquals(0, $resultSetSqlite->key());
        $baseSample = $resultSetSqlite->fetch();
        $this->assertInstanceOf(BaseSample::class, $baseSample);
        $this->assertSame(1, $baseSample->id);
        $this->assertSame('name', $baseSample->stringWithoutInitialization);
        $this->assertFalse($resultSetSqlite->valid());
        $this->assertEquals(1, $resultSetSqlite->key());
        $this->assertNull($resultSetSqlite->fetch());
    }

    public function testFetchWithoutAutoNext()
    {
        $resultSetSqlite = $this->createResultSet([
            $this->createRow(['id' => 1, 'stringWithoutInitialization' => 'first']),
            $this->createRow(['id' => 2, 'stringWithoutInitialization' => 'second']),
        ]);
        $resultSetSqlite->setReturnType(BaseSample::class);
        $current = $resultSetSqlite->current();
        $this->assertInstanceOf(BaseSample::class, $current);
        $this->assertSame(1, $current->id);
        $this->assertEquals(0, $resultSetSqlite->key());
        $this->assertSame(1, $resultSetSqlite->current()->id);
        $this->assertEquals(0, $resultSetSqlite->key());
        $first = $resultSetSqlite->fetch();
        $this->assertSame(1, $first->id);
        $this->assertEquals(1, $resultSetSqlite->key());
        $second = $resultSetSqlite->fetch();
        $this->assertSame(2, $second->id);
        $this->assertEquals(2, $resultSetSqlite->key());
        $this->assertFalse($resultSetSqlite->valid());
        $this->assertNull($resultSetSqlite->fetch());
    }

    public function testIndexNavigation()
    {
        $rows = [];
        for ($index = 0; $index < 10; $index++) {
            $rows[] = $this->createRow(['id' => $index + 1]);
        }
        $resultSetSqlite = $this->createResultSet($rows);
        $this->assertEquals(10, $resultSetSqlite->numRows());
        $this->assertEquals(0, $resultSetSqlite->key());
        $resultSetSqlite->next();
        $this->assertEquals(1, $resultSetSqlite->key());
        $resultSetSqlite->seek(-1);
        $this->assertEquals(0, $resultSetSqlite->key());
        $resultSetSqlite->seek(15);
        $this->assertEquals(9, $resultSetSqlite->key());
        $resultSetSqlite->seek(5);
        $this->assertEquals(5, $resultSetSqlite->key());
        $this->assertSame(6, $resultSetSqlite->current()->id);
        $this->assertEquals(5, $resultSetSqlite->key());
        $resultSetSqlite->rewind();
        $this->assertEquals(0, $resultSetSqlite->key());
    }

    public function testWithForeach()
    {
        $rows = [];
        for ($index = 1; $index <= 3; $index++) {
            $rows[] = $this->createRow(['id' => $index, 'stringWithoutInitialization' => 'name' . $index]);
        }
        $resultSetSqlite = $this->createResultSet($rows);
        $resultSetSqlite->setReturnType(BaseSample::class);
        $current = 0;
        foreach ($resultSetSqlite as $baseSample) {
            $this->assertEquals($current, $resultSetSqlite->key());
            $this->assertInstanceOf(BaseSample::class, $baseSample);
            $this->assertSame($current + 1, $baseSample->id);
            $current++;
        }
        $this->assertSame(3, $current);
    }

    public function testFetchWithJoinOnForeignKeyHydratesRelatedEntity()
    {
        $result = $this->createRow([
            'id' => 7192,
            'parent_self_referenced_sample_id' => 7191,
            'base_sample_id' => null,
            'text' => 'child',
            'nullable_text' => null,
            'parentSelfReferencedSample__id' => 7191,
            'parentSelfReferencedSample__parentSelfReferencedSample' => null,
            'parentSelfReferencedSample__baseSample' => null,
            'parentSelfReferencedSample__text' => 'parent',
            'parentSelfReferencedSample__nullableText' => null,
        ]);
        $joinMetadata = (new AdapterSqlite())->buildJoinOnForeignKey(JoinType::left, 'parentSelfReferencedSample', SelfReferencedSample::class, '"self_referenced_sample"');
        $resultSetSqlite = $this->createResultSet([$result]);
        $resultSetSqlite->setReturnType(SelfReferencedSample::class);
        $resultSetSqlite->setJoinMetadata([$joinMetadata]);
        $entity = $resultSetSqlite->fetch();
        $this->assertSame([], $entity->getForeignKeyIndexes());
        $this->assertInstanceOf(SelfReferencedSample::class, $entity->parentSelfReferencedSample);
        $this->assertSame(7191, $entity->parentSelfReferencedSample->id);
        $this->assertSame('parent', $entity->parentSelfReferencedSample->text);
    }
}
