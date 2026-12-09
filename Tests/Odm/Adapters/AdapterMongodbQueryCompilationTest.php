<?php

/*
 * The MIT License
 *
 * Copyright (c) 2020-present Valentino de Lapa.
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

namespace SismaFramework\Tests\Odm\Adapters;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Debugger;
use SismaFramework\Odm\Adapters\AdapterMongodb;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\HelperClasses\DocumentQuery;

/**
 * @author Valentino de Lapa
 */
class AdapterMongodbQueryCompilationTest extends TestCase
{
    private AdapterMongodb $adapter;

    #[\Override]
    public function setUp(): void
    {
        $this->adapter = new AdapterMongodb($this->createStub(Config::class), $this->createStub(Debugger::class));
    }

    public static function likePatternProvider(): array
    {
        return [
            'prefix' => ['al%', '^al.*$'],
            'contains' => ['%ph%', '^.*ph.*$'],
            'single character' => ['b_ta', '^b.ta$'],
            'no wildcard' => ['alpha', '^alpha$'],
            'escaped percent' => ['100\\%', '^100%$'],
            'escaped underscore' => ['a\\_b', '^a_b$'],
            'escaped backslash' => ['a\\\\b', '^a\\\\b$'],
            'trailing backslash' => ['a\\', '^a\\\\$'],
            'regex characters' => ['a.b(c)*[d]', '^a\\.b\\(c\\)\\*\\[d\\]$'],
            'multibyte wildcard' => ['però_', '^però.$'],
            'multibyte literal' => ['caffè%', '^caffè.*$'],
        ];
    }

    #[DataProvider('likePatternProvider')]
    public function testLikeIsTranslatedIntoAnAnchoredRegex(string $pattern, string $expectedRegex): void
    {
        $filter = $this->adapter->compileQuery((new DocumentQuery())->where('title', FilterOperator::like, $pattern));

        $this->assertSame(['title' => ['$regex' => $expectedRegex, '$options' => 'is']], $filter);
    }

    public function testNotLikeNegatesTheTranslatedRegex(): void
    {
        $filter = $this->adapter->compileQuery((new DocumentQuery())->where('title', FilterOperator::notLike, '%draft%'));

        $this->assertSame(['title' => ['$not' => ['$regex' => '^.*draft.*$', '$options' => 'is']]], $filter);
    }

    public function testRegexIsPassedAsIs(): void
    {
        $filter = $this->adapter->compileQuery((new DocumentQuery())->where('code', FilterOperator::regex, '^[A-Z]{3}-\d+$'));

        $this->assertSame(['code' => ['$regex' => '^[A-Z]{3}-\d+$', '$options' => 'i']], $filter);
    }

    public function testGroupIsCompiledAsNestedCondition(): void
    {
        $query = (new DocumentQuery())
                ->where('status', FilterOperator::equal, 'published')
                ->andWhereGroup(fn(DocumentQuery $group) => $group
                        ->where('views', FilterOperator::greater, 100)
                        ->orWhere('featured', FilterOperator::equal, true));

        $this->assertSame([
            '$and' => [
                ['status' => ['$eq' => 'published']],
                ['$or' => [
                    ['views' => ['$gt' => 100]],
                    ['featured' => ['$eq' => true]],
                ]],
            ],
        ], $this->adapter->compileQuery($query));
    }

    public function testGroupsCanBeNestedAndCombinedWithOr(): void
    {
        $query = (new DocumentQuery())
                ->whereGroup(fn(DocumentQuery $group) => $group
                        ->where('a', FilterOperator::equal, 1)
                        ->andWhereGroup(fn(DocumentQuery $innerGroup) => $innerGroup
                                ->where('b', FilterOperator::equal, 2)
                                ->orWhere('c', FilterOperator::equal, 3)))
                ->orWhere('d', FilterOperator::equal, 4);

        $this->assertSame([
            '$or' => [
                ['$and' => [
                    ['a' => ['$eq' => 1]],
                    ['$or' => [
                        ['b' => ['$eq' => 2]],
                        ['c' => ['$eq' => 3]],
                    ]],
                ]],
                ['d' => ['$eq' => 4]],
            ],
        ], $this->adapter->compileQuery($query));
    }

    public function testSingleGroupIsNotWrapped(): void
    {
        $query = (new DocumentQuery())->whereGroup(fn(DocumentQuery $group) => $group->where('a', FilterOperator::equal, 1));

        $this->assertSame(['a' => ['$eq' => 1]], $this->adapter->compileQuery($query));
    }

    public function testNotRegexNegatesTheRegex(): void
    {
        $filter = $this->adapter->compileQuery((new DocumentQuery())->where('code', FilterOperator::notRegex, '^tmp'));

        $this->assertSame(['code' => ['$not' => ['$regex' => '^tmp', '$options' => 'i']]], $filter);
    }
}
