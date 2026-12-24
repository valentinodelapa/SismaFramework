<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\Utils;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Upgrade\Utils\PropertyDefaultValueMethodParser;

class PropertyDefaultValueMethodParserTest extends TestCase
{

    private PropertyDefaultValueMethodParser $parser;

    protected function setUp(): void
    {
        $this->parser = new PropertyDefaultValueMethodParser();
    }

    public function testExtractAssignmentsSplitsStatementsOutsideStringsAndBrackets(): void
    {
        $methodBody = "\n        \$this->title = 'a; b';\n        /* \$this->ignored = 1; */\n        \$this->tags = ['x' => strlen('y;z')];\n";

        $this->assertSame(['title' => "'a; b'", 'tags' => "['x' => strlen('y;z')]"], $this->parser->extractAssignments($methodBody));
    }

    public function testExtractAssignmentsRejectsOtherStatements(): void
    {
        $this->assertNull($this->parser->extractAssignments('$this->views = 0; $this->log();'));
        $this->assertNull($this->parser->extractAssignments('$views = 0;'));
        $this->assertNull($this->parser->extractAssignments('$this->views == 0;'));
    }

    #[DataProvider('constantExpressionProvider')]
    public function testIsConstantExpression(string $expression, bool $expectedResult): void
    {
        $this->assertSame($expectedResult, $this->parser->isConstantExpression($expression));
    }

    public static function constantExpressionProvider(): array
    {
        return [
            'string' => ["'draft'", true],
            'string with parentheses' => ["'f(x)'", true],
            'enum case' => ['ArticleStatus::DRAFT', true],
            'class constant' => ['self::MAX_VIEWS * 2', true],
            'array' => ["['one', array(2, 3)]", true],
            'null' => ['null', true],
            'variable' => ['$this->defaultViews', false],
            'instantiation' => ['new SismaDateTime()', false],
            'function call' => ['time()', false],
            'static call' => ["SismaDate::createFromFormat('Y-m-d', '2020-01-01')", false],
            'static constant' => ['static::DEFAULT', false],
        ];
    }

    public function testParseNewExpression(): void
    {
        $this->assertSame(['className' => 'SismaJson', 'arguments' => "['a' => new X()]"], $this->parser->parseNewExpression("new SismaJson(['a' => new X()])"));
        $this->assertNull($this->parser->parseNewExpression('new A() ?? new B()'));
        $this->assertNull($this->parser->parseNewExpression('SismaDate::create()'));
    }

    #[DataProvider('constantArgumentListProvider')]
    public function testIsConstantArgumentList(string $arguments, bool $expectedResult): void
    {
        $this->assertSame($expectedResult, $this->parser->isConstantArgumentList($arguments));
    }

    public static function constantArgumentListProvider(): array
    {
        return [
            'empty' => ['', true],
            'literals' => ["'2020-01-01', ['tags' => []]", true],
            'nested instantiation' => ["new \\DateTimeZone('UTC')", true],
            'dependency' => ['$this->dataMapper', false],
            'function call' => ['date(\'Y\')', false],
        ];
    }
}
