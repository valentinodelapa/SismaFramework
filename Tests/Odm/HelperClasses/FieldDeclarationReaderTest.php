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

namespace SismaFramework\Tests\Odm\HelperClasses;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Odm\Attributes\ListOf;
use SismaFramework\Odm\BaseClasses\BaseEmbeddedDocument;
use SismaFramework\Odm\Exceptions\FieldTypeException;
use SismaFramework\Odm\Exceptions\UnsupportedOperationException;
use SismaFramework\Odm\HelperClasses\FieldDeclaration;
use SismaFramework\Odm\HelperClasses\FieldDeclarationReader;
use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\Attributes\Encrypted;
use SismaFramework\Orm\Exceptions\InvalidPropertyException;
use SismaFramework\TestsApplication\Documents\ReferencedSampleNote;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Entities\ReferencedSample;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
class FieldDeclarationReaderTest extends TestCase
{
    public function testReadsTypesNullabilityAndDefaultValues(): void
    {
        $container = new class extends BaseEmbeddedDocument {

            public ?int $views = 3;
            protected SampleType $type = SampleType::one;
            #[ListOf(SampleType::class)]
            protected array $types = [];
            protected array $tags;
            protected mixed $notes;
            protected $untyped;
            private string $internalState = 'private';
            protected static string $shared = 'static';
        };

        $fieldDeclarations = FieldDeclarationReader::read($container::class);

        $this->assertSame([
            'views' => 'int',
            'type' => SampleType::class,
            'types' => [SampleType::class],
            'tags' => 'array',
            'notes' => null,
            'untyped' => null,
        ], array_map(fn(FieldDeclaration $fieldDeclaration): string|array|null => $fieldDeclaration->type, $fieldDeclarations));
        $this->assertSame(['views', 'notes', 'untyped'], array_keys(array_filter($fieldDeclarations, fn(FieldDeclaration $fieldDeclaration): bool => $fieldDeclaration->allowsNull)));
        $this->assertSame(['views' => 3, 'type' => SampleType::one, 'types' => []], $container->toArray());
    }

    public function testSelfTypeAndInheritedIdentifier(): void
    {
        $fieldDeclarations = FieldDeclarationReader::read(ReferencedSampleNote::class);

        $this->assertSame(ReferencedSampleNote::class, $fieldDeclarations['previousNote']->type);
        $this->assertSame(ReferencedSample::class, $fieldDeclarations['referencedSample']->type);
        $this->assertNull($fieldDeclarations['_id']->type);
    }

    public static function invalidDeclarationProvider(): array
    {
        return [
            'union type' => [fn() => new class extends BaseEmbeddedDocument {
                    protected int|string $code;
                }, FieldTypeException::class, 'must declare a single type'],
            'unsupported class' => [fn() => new class extends BaseEmbeddedDocument {
                    protected \DateInterval $duration;
                }, FieldTypeException::class, 'unsupported field type DateInterval'],
            'unsupported element type' => [fn() => new class extends BaseEmbeddedDocument {
                    #[ListOf('integer')]
                    protected array $codes;
                }, FieldTypeException::class, 'unsupported field type integer'],
            'list that is not an array' => [fn() => new class extends BaseEmbeddedDocument {
                    #[ListOf('int')]
                    protected string $codes;
                }, FieldTypeException::class, 'must declare the type array'],
            'readonly' => [fn() => new class extends BaseEmbeddedDocument {
                    protected readonly string $code;
                }, FieldTypeException::class, 'cannot be readonly'],
            'encrypted' => [fn() => new class extends BaseEmbeddedDocument {
                    #[Encrypted]
                    protected string $code;
                }, UnsupportedOperationException::class, 'supported only by the entities'],
            'document reference with default value' => [fn() => new class extends BaseEmbeddedDocument {
                    #[DefaultValue]
                    protected SampleDocument $sample;
                }, FieldTypeException::class, 'is a reference and cannot use'],
            'entity reference with default value' => [fn() => new class extends BaseEmbeddedDocument {
                    #[DefaultValue]
                    protected ReferencedSample $referencedSample;
                }, FieldTypeException::class, 'is a reference and cannot use'],
            'scalar default value' => [fn() => new class extends BaseEmbeddedDocument {
                    #[DefaultValue('IT')]
                    protected string $country;
                }, InvalidPropertyException::class, 'declare it in the property declaration'],
            'attribute that does not exist' => [fn() => new class extends BaseEmbeddedDocument {
                    #[MissingAttribute]
                    protected string $country;
                }, InvalidPropertyException::class, 'which does not exist'],
        ];
    }

    #[DataProvider('invalidDeclarationProvider')]
    public function testInvalidDeclarationsAreRejected(\Closure $createContainer, string $exceptionClass, string $message): void
    {
        $this->expectException($exceptionClass);
        $this->expectExceptionMessage($message);
        $createContainer();
    }
}
