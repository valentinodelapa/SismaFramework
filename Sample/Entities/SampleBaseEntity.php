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

namespace SismaFramework\Sample\Entities;

use SismaFramework\Orm\Attributes\Column;
use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\Attributes\Encrypted;
use SismaFramework\Orm\Attributes\Index;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Sample\Enumerations\ArticleStatus;

/**
 * Esempio di Entity base con diverse tipologie di proprietà
 *
 * Questa entity mostra:
 * - Tipi nativi (int, string, float, bool)
 * - Custom types (SismaDateTime)
 * - BackedEnum (ArticleStatus)
 * - Proprietà nullable
 * - Proprietà con valori default
 * - Crittografia di proprietà sensibili
 *
 * @author Valentino de Lapa
 */
#[Index(['status'])]
#[Index(['featured'])]
#[Index(['publishedAt'])]
#[Index(['title', 'content'], text: true)]
class SampleBaseEntity extends BaseEntity
{
    protected int $id;

    /** Titolo dell'articolo */
    protected string $title;

    /** Contenuto dell'articolo (nullable) */
    #[Column(type: ColumnType::text)]
    protected ?string $content = null;

    /** Punteggio/rating dell'articolo (esempio di float) */
    #[Column(precision: 3, scale: 2)]
    protected float $rating = 0.0;

    /** Flag per articolo in evidenza */
    protected bool $featured = false;

    /** Data di pubblicazione (custom type) */
    #[DefaultValue]
    protected SismaDateTime $publishedAt;

    /** Stato dell'articolo (BackedEnum) */
    protected ArticleStatus $status = ArticleStatus::DRAFT;

    /** Note interne sensibili (verranno crittografate) */
    #[Encrypted]
    protected ?string $internalNotes = null;
    protected ?string $internalNotesInitializationVector = null;
}
