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

namespace SismaFramework\Tests\Orm\CustomTypes;

use PHPUnit\Framework\TestCase;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\Interfaces\CustomDateTimeInterface;
use SismaFramework\Orm\Interfaces\CustomTypeInterface;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class SismaDateTest extends TestCase
{
    public function testSismaDate()
    {
        $originalDate = "2020-01-15";
        $sismaDate = new SismaDate($originalDate);
        $this->assertInstanceOf(SismaDate::class, $sismaDate);
        $date = $sismaDate->format('Y-m-d');
        $this->assertIsString($date);
        $this->assertEquals($originalDate, $date);
        $this->assertEquals('00:00:00', $sismaDate->format('H:i:s'));
    }
    
    public function testEquals()
    {
        $sismaDateOne = new SismaDate('2020-01-01');
        $this->assertEquals('00:00:00', $sismaDateOne->format('H:i:s'));
        $sismaDateTwo = new SismaDate('2020-01-01');
        $this->assertEquals('00:00:00', $sismaDateTwo->format('H:i:s'));
        $sismaDateThree = new SismaDate('2020-01-02');
        $this->assertEquals('00:00:00', $sismaDateThree->format('H:i:s'));
        $this->assertTrue($sismaDateOne->equals($sismaDateTwo));
        $this->assertfalse($sismaDateOne->equals($sismaDateThree));

    }

    public function testIsCustomType()
    {
        $sismaDate = new SismaDate('2020-01-01');
        $this->assertInstanceOf(CustomDateTimeInterface::class, $sismaDate);
        $this->assertInstanceOf(CustomTypeInterface::class, $sismaDate);
    }

    public function testEqualsWithOtherCustomType()
    {
        $sismaDate = new SismaDate('2020-01-01');
        $this->assertFalse($sismaDate->equals(new SismaJson()));
    }

    public function testCreateFromFormatReturnsMidnightOfTheParsedDate()
    {
        $sismaDate = SismaDate::createFromFormat('Y-m-d', '2020-01-15');
        $this->assertInstanceOf(SismaDate::class, $sismaDate);
        $this->assertEquals('2020-01-15 00:00:00', $sismaDate->format('Y-m-d H:i:s'));
        $this->assertTrue($sismaDate->equals(new SismaDate('2020-01-15')));
    }

    public function testCreateFromFormatKeepsTheParsedTimezone()
    {
        $sismaDate = SismaDate::createFromFormat('Y-m-d', '2020-01-15', new \DateTimeZone('Europe/Rome'));
        $this->assertEquals('Europe/Rome', $sismaDate->getTimezone()->getName());
        $this->assertEquals('2020-01-15 00:00:00', $sismaDate->format('Y-m-d H:i:s'));
    }

    public function testCreateFromFormatWithInvalidDateReturnsFalse()
    {
        $this->assertFalse(SismaDate::createFromFormat('Y-m-d', 'not a date'));
    }

    public function testEqualsComparesOnlyTheDate()
    {
        $sismaDate = new SismaDate('2020-01-15');
        $this->assertTrue($sismaDate->equals($sismaDate->setTime(13, 47, 43)));
        $this->assertFalse($sismaDate->equals($sismaDate->modify('+1 day')));
    }
}
