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

namespace SismaFramework\Tests\Odm\BaseClasses;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Core\Enumerations\ResponseType;
use SismaFramework\Core\Exceptions\FormException;
use SismaFramework\Core\Exceptions\InvalidArgumentException;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Debugger;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Odm\BaseClasses\BaseAdapter;
use SismaFramework\Odm\BaseClasses\BaseForm;
use SismaFramework\Odm\ResultSets\ResultSetMongodb;
use SismaFramework\Orm\Enumerations\FilterType;
use SismaFramework\TestsApplication\DocumentForms\SampleAddressForm;
use SismaFramework\TestsApplication\DocumentForms\SampleCommentForm;
use SismaFramework\TestsApplication\DocumentForms\TypedDocumentForm;
use SismaFramework\TestsApplication\Documents\SampleAddress;
use SismaFramework\TestsApplication\Documents\SampleComment;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
class BaseFormTest extends TestCase
{
    private const string REFERENCED_ID = '664f3a2c9b1e8a0012345678';

    private Request $requestStub;
    private Debugger $debuggerStub;

    #[\Override]
    public function setUp(): void
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['documentModelNamespace', 'TestsApplication\\DocumentModels\\'],
                    ['documentNamespace', 'TestsApplication\\Documents\\'],
                    ['odmCache', false],
        ]);
        Config::setInstance($configStub);
        $adapterStub = $this->createStub(BaseAdapter::class);
        $adapterStub->method('find')->willReturnCallback(fn(string $collection, $query): ResultSetMongodb => new ResultSetMongodb(
                $query->getConditions()[0]['value'] === self::REFERENCED_ID ? [['_id' => self::REFERENCED_ID, 'title' => 'Referenced']] : []
        ));
        BaseAdapter::setDefault($adapterStub);
        $this->debuggerStub = $this->createStub(Debugger::class);
        $this->requestStub = $this->createStub(Request::class);
        $this->requestStub->query = $this->requestStub->input = $this->requestStub->cookie = $this->requestStub->files = $this->requestStub->server = $this->requestStub->headers = [];
    }

    private function submit(array $input, ?TypedDocument $document = null): TypedDocumentForm
    {
        $form = new TypedDocumentForm($document, debugger: $this->debuggerStub);
        $this->requestStub->input = $input + ['submitted' => 'on'];
        $form->handleRequest($this->requestStub);
        return $form;
    }

    public function testFormNotSubmitted(): void
    {
        $form = new TypedDocumentForm(debugger: $this->debuggerStub);
        $form->handleRequest($this->requestStub);

        $this->assertFalse($form->isSubmitted());
    }

    public function testValidFormResolvesANewDocument(): void
    {
        $form = $this->submit([
            'title' => 'Title',
            'views' => '10',
            'published' => 'on',
            'type' => 'O',
            'sample' => self::REFERENCED_ID,
            'address' => ['city' => 'Roma', 'floor' => '3'],
            'comments' => [['text' => 'First', 'approved' => '1'], ['text' => 'Second', 'approved' => '0']],
        ]);

        $this->assertTrue($form->isSubmitted());
        $this->assertTrue($form->isValid());
        $this->assertSame(ResponseType::httpOk, $form->getResponseType());
        $document = $form->resolveDocument();
        $this->assertInstanceOf(TypedDocument::class, $document);
        $this->assertSame('Title', $document->title);
        $this->assertSame(10, $document->views);
        $this->assertTrue($document->published);
        $this->assertSame(SampleType::one, $document->type);
        $this->assertInstanceOf(SampleDocument::class, $document->sample);
        $this->assertSame('Referenced', $document->sample->title);
        $this->assertInstanceOf(SampleAddress::class, $document->address);
        $this->assertSame(3, $document->address->floor);
        $this->assertContainsOnlyInstancesOf(SampleComment::class, $document->comments);
        $this->assertFalse($document->comments[1]->approved);
        $this->assertTrue($document->isModified());
    }

    public function testMissingBooleanFieldIsFalse(): void
    {
        $form = $this->submit(['title' => 'Title']);

        $this->assertTrue($form->isValid());
        $this->assertFalse($form->resolveDocument()->published);
    }

    public function testNullableFieldsMayBeEmpty(): void
    {
        $form = $this->submit(['title' => 'Title', 'views' => '', 'type' => '']);

        $this->assertTrue($form->isValid());
        $this->assertNull($form->getDocumentDataToStandardEntity()->views);
    }

    public function testFieldThatFailsItsFilterIsAnError(): void
    {
        $form = $this->submit(['title' => '']);

        $this->assertFalse($form->isValid());
        $this->assertTrue($form->getFilterErrors()->titleError);
        $this->assertFalse($form->getFilterErrors()->viewsError);
        $this->assertSame(ResponseType::httpBadRequest, $form->getResponseType());
    }

    public static function unconvertibleValueProvider(): array
    {
        return [
            'integer' => ['views', 'abc'],
            'enumeration' => ['type', 'X'],
            'missing reference' => ['sample', '507f1f77bcf86cd799439011'],
        ];
    }

    #[DataProvider('unconvertibleValueProvider')]
    public function testUnconvertibleValueIsAnErrorAndKeepsTheInput(string $fieldName, string $input): void
    {
        $form = $this->submit(['title' => 'Title', $fieldName => $input]);

        $this->assertFalse($form->isValid());
        $this->assertTrue($form->getFilterErrors()->{$fieldName . 'Error'});
        $this->assertSame($input, $form->getDocumentDataToStandardEntity()->$fieldName);
    }

    public function testErrorInsideAnEmbeddedDocumentFormInvalidatesTheForm(): void
    {
        $form = $this->submit([
            'title' => 'Title',
            'comments' => [['text' => 'First', 'approved' => '1'], ['text' => '', 'approved' => '1']],
        ]);

        $this->assertFalse($form->isValid());
        $this->assertFalse($form->getFilterErrors()->comments[0]->textError);
        $this->assertTrue($form->getFilterErrors()->comments[1]->textError);
    }

    public function testCustomFilterIsApplied(): void
    {
        $form = $this->submit(['title' => 'forbidden']);

        $this->assertFalse($form->isValid());
    }

    public function testUndeclaredFieldIsKeptAsSubmitted(): void
    {
        $form = $this->submit(['title' => 'Title', 'note' => 'Free text']);

        $this->assertTrue($form->isValid());
        $this->assertSame('Free text', $form->resolveDocument()->note);
    }

    public function testFieldsWithoutFilterAreIgnored(): void
    {
        $form = $this->submit(['title' => 'Title', 'code' => 'ignored']);

        $this->assertTrue($form->isValid());
        $this->assertNull($form->resolveDocument()->code);
    }

    public function testUpdateFormKeepsTheEmbeddedDocumentInstances(): void
    {
        $document = new TypedDocument();
        $document->hydrate([
            '_id' => 'typed-1',
            'title' => 'Title',
            'address' => ['city' => 'Roma'],
            'comments' => [['text' => 'First', 'approved' => true]],
        ]);
        $address = $document->address;
        $comment = $document->comments[0];

        $form = $this->submit([
            'title' => 'Title',
            'address' => ['city' => 'Milano'],
            'comments' => [['text' => 'Changed', 'approved' => '1']],
        ], $document);

        $this->assertTrue($form->isValid());
        $this->assertSame('typed-1', $form->getDocumentDataToStandardEntity()->_id);
        $resolvedDocument = $form->resolveDocument();
        $this->assertSame($document, $resolvedDocument);
        $this->assertSame($address, $resolvedDocument->address);
        $this->assertSame('Milano', $resolvedDocument->address->city);
        $this->assertSame($comment, $resolvedDocument->comments[0]);
        $this->assertSame('Changed', $comment->text);
        $this->assertTrue($resolvedDocument->isModified());
    }

    public function testListOfEmbeddedDocumentsFollowsTheSubmittedKeys(): void
    {
        $document = new TypedDocument();
        $document->hydrate(['title' => 'Title', 'comments' => [['text' => 'First'], ['text' => 'Second']]]);

        $form = $this->submit(['title' => 'Title', 'comments' => [['text' => 'Only', 'approved' => '1']]], $document);

        $this->assertTrue($form->isValid());
        $this->assertCount(1, $form->resolveDocument()->comments);
    }

    public function testDocumentOfAnotherClassIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TypedDocumentForm(new SampleDocument(), debugger: $this->debuggerStub);
    }

    public function testFormOfAnotherEmbeddedDocumentIsRejected(): void
    {
        $form = new class(null, debugger: $this->debuggerStub) extends TypedDocumentForm {
            #[\Override]
            protected function setDocumentFromForm(): void
            {
                $this->addDocumentFromForm('address', SampleCommentForm::class);
            }
        };

        $this->expectException(FormException::class);
        $form->handleRequest($this->requestStub);
    }

    public function testFormForAFieldThatIsNotAnEmbeddedDocumentIsRejected(): void
    {
        $form = new class(null, debugger: $this->debuggerStub) extends TypedDocumentForm {
            #[\Override]
            protected function setDocumentFromForm(): void
            {
                $this->addDocumentFromForm('sample', SampleAddressForm::class);
            }
        };

        $this->expectException(FormException::class);
        $form->handleRequest($this->requestStub);
    }

    public function testDocumentNameMustBeADocument(): void
    {
        $this->expectException(FormException::class);
        new class(null, debugger: $this->debuggerStub) extends BaseForm {
            #[\Override]
            protected static function getDocumentName(): string
            {
                return \stdClass::class;
            }

            #[\Override]
            protected function injectRequest(): void
            {
            }

            #[\Override]
            protected function setFilterFieldsMode(): void
            {
                $this->addFilterFieldMode('title', FilterType::isString);
            }

            #[\Override]
            protected function setDocumentFromForm(): void
            {
            }

            #[\Override]
            protected function customFilter(): bool
            {
                return true;
            }
        };
    }
}
