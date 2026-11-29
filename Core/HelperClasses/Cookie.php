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

/**
 * Scrive e cancella i cookie della risposta.
 *
 * È una classe da iniettare (come Session) perché chi la usa possa essere
 * verificato senza inviare intestazioni HTTP: path, dominio e SameSite sono
 * quelli del cookie di sessione (SESSION_COOKIE_PATH, SESSION_COOKIE_DOMAIN,
 * SESSION_COOKIE_SAME_SITE), i cookie sono sempre HttpOnly.
 *
 * @author Valentino de Lapa
 */
class Cookie
{

    private Config $config;

    public function __construct(?Config $customConfig = null)
    {
        $this->config = $customConfig ?? Config::getInstance();
    }

    public function set(string $name, string $value, int $expires, bool $secure): bool
    {
        return setcookie($name, $value, $this->getOptions($expires, $secure));
    }

    public function delete(string $name, bool $secure): bool
    {
        return setcookie($name, '', $this->getOptions(1, $secure));
    }

    private function getOptions(int $expires, bool $secure): array
    {
        return [
            'expires' => $expires,
            'path' => $this->config->sessionCookiePath,
            'domain' => $this->config->sessionCookieDomain,
            'secure' => $secure,
            'httponly' => true,
            'samesite' => $this->config->sessionCookieSameSite,
        ];
    }
}
