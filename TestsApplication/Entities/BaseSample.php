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

namespace SismaFramework\TestsApplication\Entities;

use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */

class BaseSample extends BaseEntity
{

    protected int $id;
    protected ReferencedSample $referencedEntityWithoutInitialization;
    #[DefaultValue]
    protected ReferencedSample $referencedEntityWithInitialization;
    protected ?ReferencedSample $nullableReferencedEntityWithInitialization = null;
    protected OtherReferencedSample $otherReferencedSample;
    protected SismaDateTime $datetimeWithoutInitialization;
    protected SismaDate $dateWithoutInitialization;
    protected SismaTime $timeWithoutInitialization;
    #[DefaultValue(new SismaDateTime('2020-01-01 00:00:00'))]
    protected SismaDateTime $datetimeWithInitialization;
    #[DefaultValue(new SismaDate('2020-01-01'))]
    protected SismaDate $dateWithInitialization;
    #[DefaultValue(new SismaTime('1970-01-01 10:31:25'))]
    protected SismaTime $timeWithInitialization;
    protected ?SismaDateTime $datetimeNullableWithInitialization = null;
    protected ?SismaDate $dateNullableWithInitialization = null;
    protected ?SismaTime $timeNullableWithInitialization = null;
    protected SismaJson $jsonWithoutInitialization;
    #[DefaultValue(new SismaJson(['name' => 'base sample', 'tags' => ['one', 'two']]))]
    protected SismaJson $jsonWithInitialization;
    protected ?SismaJson $jsonNullableWithInitialization = null;
    protected SampleType $enumWithoutInitialization;
    protected SampleType $enumWithInitialization = SampleType::one;
    protected ?SampleType $enumNullableWithInitialization = null;
    protected string $stringWithoutInitialization;
    protected string $stringWithInitialization = 'base sample';
    protected ?string $nullableStringWithInitialization = null;
    protected ?string $nullableSecureString = null;
    protected bool $boolean;

}
