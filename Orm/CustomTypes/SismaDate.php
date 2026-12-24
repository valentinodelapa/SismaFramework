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

namespace SismaFramework\Orm\CustomTypes;

use SismaFramework\Orm\Interfaces\CustomDateTimeInterface;
use SismaFramework\Orm\Interfaces\CustomTypeInterface;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class SismaDate extends \DateTimeImmutable implements CustomDateTimeInterface
{

    public function __construct(string $datetime = "now", ?\DateTimeZone $timezone = null)
    {
        $tempDateTime = new \DateTimeImmutable($datetime, $timezone);
        $dateOnlyString = $tempDateTime->format('Y-m-d');
        $midnightDateTimeString = $dateOnlyString . ' 00:00:00';
        parent::__construct($midnightDateTimeString, $timezone);
    }

    #[\Override]
    public static function createFromFormat(string $format, string $datetime, ?\DateTimeZone $timezone = null): static|false
    {
        $parsedDateTime = \DateTimeImmutable::createFromFormat($format, $datetime, $timezone);
        return $parsedDateTime === false ? false : new static($parsedDateTime->format('Y-m-d'), $parsedDateTime->getTimezone());
    }

    #[\Override]
    public function equals(CustomTypeInterface $other): bool
    {
        return ($other instanceof CustomDateTimeInterface) && ($this->format('Y-m-d') === $other->format('Y-m-d'));
    }
}
