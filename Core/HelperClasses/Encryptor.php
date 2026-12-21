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

namespace SismaFramework\Core\HelperClasses;

use SismaFramework\Core\HelperClasses\Config;

/**
 *
 * @author Valentino de Lapa
 */
class Encryptor
{

    public static function getSimpleRandomToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function getSimpleHash(#[\SensitiveParameter] string $text, ?Config $customConfig = null): string
    {
        $config = $customConfig ?? Config::getInstance();
        return hash($config->simpleHashAlgorithm, $text);
    }

    public static function verifySimpleHash(#[\SensitiveParameter] string $text, string $hash, ?Config $customConfig = null): bool
    {
        $config = $customConfig ?? Config::getInstance();
        return hash($config->simpleHashAlgorithm, $text) === $hash;
    }

    public static function getBlowfishHash(#[\SensitiveParameter] string $text, ?Config $customConfig = null): string
    {
        $config = $customConfig ?? Config::getInstance();
        return password_hash($text, PASSWORD_BCRYPT, [
            'cost' => $config->blowfishHashWorkload
        ]);
    }

    public static function verifyBlowfishHash(#[\SensitiveParameter] string $text, string $hash): bool
    {
        return password_verify($text, $hash);
    }

    public static function createInitializationVector(?Config $customConfig = null): string
    {
        $config = $customConfig ?? Config::getInstance();
        return random_bytes($config->initializationVectorBytes);
    }

    public static function encryptString(#[\SensitiveParameter] string $plainText, string $initializationVector, ?Config $customConfig = null): string
    {
        $config = $customConfig ?? Config::getInstance();
        return openssl_encrypt($plainText, $config->encryptionAlgorithm, $config->encryptionPassphrase, 0, $initializationVector);
    }

    public static function decryptString(string $cipherText, string $initializationVector, ?Config $customConfig = null): string|false
    {
        $config = $customConfig ?? Config::getInstance();
        return openssl_decrypt($cipherText, $config->encryptionAlgorithm, $config->encryptionPassphrase, 0, $initializationVector);
    }
}
