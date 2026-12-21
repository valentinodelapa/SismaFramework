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

namespace SismaFramework\Security\HttpClasses;

use SismaFramework\Core\Enumerations\CommunicationProtocol;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Cookie;
use SismaFramework\Core\HelperClasses\Filter;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Communication;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Security\BaseClasses\BaseAuthentication;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\RememberMeInterface;
use SismaFramework\Security\Interfaces\Models\RememberMeModelInterface;

/**
 *
 * @author Valentino de Lapa
 */
class RememberMeAuthentication extends BaseAuthentication
{

    private const string TOKEN_SEPARATOR = ':';

    private RememberMeModelInterface $rememberMeModelInterface;
    private Cookie $cookie;
    private Config $config;

    public function __construct(Request $request, Filter $filter = new Filter(), Session $session = new Session(), Cookie $cookie = new Cookie(), ?Config $customConfig = null)
    {
        parent::__construct($request, $filter, $session);
        $this->cookie = $cookie;
        $this->config = $customConfig ?? Config::getInstance();
    }

    public function setRememberMeModelInterface(RememberMeModelInterface $rememberMeModelInterface): void
    {
        $this->rememberMeModelInterface = $rememberMeModelInterface;
    }

    public function isRememberMeRequested(): bool
    {
        $value = $this->request->input[$this->config->authenticationRememberMeField] ?? null;
        return $this->filter->isString($value) && ($value !== '0');
    }

    public function remember(AuthenticableInterface $authenticableInterface, DataMapper $dataMapper = new DataMapper()): void
    {
        $presentedRememberMeInterface = $this->getPresentedRememberMeInterfaceWithCorrectValidator();
        if ($presentedRememberMeInterface instanceof RememberMeInterface) {
            $dataMapper->delete($presentedRememberMeInterface);
        }
        $this->issue($authenticableInterface, time() + $this->config->rememberMeLifetime, $dataMapper);
    }

    public function checkRememberMe(DataMapper $dataMapper = new DataMapper()): bool
    {
        $parts = $this->getCookieParts();
        if ($parts === null) {
            return false;
        }
        [$selector, $validator] = $parts;
        $rememberMeInterface = $this->rememberMeModelInterface->getRememberMeInterfaceBySelector($selector);
        if (($rememberMeInterface instanceof RememberMeInterface) === false) {
            return false;
        }
        $authenticableInterface = $rememberMeInterface->getAuthenticableInterface();
        if ($this->isValidatorCorrect($rememberMeInterface, $validator) === false) {
            $this->forgetAll($authenticableInterface, $dataMapper);
            $this->forgetCookie();
            return false;
        }
        if ($dataMapper->delete($rememberMeInterface) === false) {
            return false;
        }
        $expirationTimestamp = $rememberMeInterface->getExpirationDate()->getTimestamp();
        if ($expirationTimestamp <= time()) {
            $this->forgetCookie();
            return false;
        }
        $this->authenticableInterface = $authenticableInterface;
        $this->issue($authenticableInterface, $expirationTimestamp, $dataMapper);
        return true;
    }

    public function forget(DataMapper $dataMapper = new DataMapper()): void
    {
        $presentedRememberMeInterface = $this->getPresentedRememberMeInterfaceWithCorrectValidator();
        if ($presentedRememberMeInterface instanceof RememberMeInterface) {
            $dataMapper->delete($presentedRememberMeInterface);
        }
        $this->forgetCookie();
    }

    public function forgetAll(AuthenticableInterface $authenticableInterface, DataMapper $dataMapper = new DataMapper()): void
    {
        foreach ($this->rememberMeModelInterface->getRememberMeInterfaceCollectionByAuthenticableInterface($authenticableInterface) as $rememberMeInterface) {
            $dataMapper->delete($rememberMeInterface);
        }
    }

    private function issue(AuthenticableInterface $authenticableInterface, int $expirationTimestamp, DataMapper $dataMapper): void
    {
        $selector = bin2hex(random_bytes($this->config->rememberMeSelectorBytes));
        $validator = bin2hex(random_bytes($this->config->rememberMeValidatorBytes));
        $rememberMeInterface = $this->rememberMeModelInterface->createRememberMeInterface(
                $authenticableInterface,
                $selector,
                $this->getTokenHash($validator),
                (new SismaDateTime())->setTimestamp($expirationTimestamp)
        );
        $dataMapper->save($rememberMeInterface);
        $this->cookie->set($this->config->rememberMeCookieName, $selector . self::TOKEN_SEPARATOR . $validator, $expirationTimestamp, $this->isSecure());
    }

    private function getPresentedRememberMeInterfaceWithCorrectValidator(): ?RememberMeInterface
    {
        $parts = $this->getCookieParts();
        if ($parts === null) {
            return null;
        }
        $rememberMeInterface = $this->rememberMeModelInterface->getRememberMeInterfaceBySelector($parts[0]);
        if (($rememberMeInterface instanceof RememberMeInterface) && $this->isValidatorCorrect($rememberMeInterface, $parts[1])) {
            return $rememberMeInterface;
        }
        return null;
    }

    private function isValidatorCorrect(RememberMeInterface $rememberMeInterface, #[\SensitiveParameter] string $validator): bool
    {
        return hash_equals($rememberMeInterface->getTokenHash(), $this->getTokenHash($validator));
    }

    private function getCookieParts(): ?array
    {
        $value = $this->request->cookie[$this->config->rememberMeCookieName] ?? null;
        if ($this->filter->isString($value) === false) {
            return null;
        }
        $parts = explode(self::TOKEN_SEPARATOR, $value);
        if ((count($parts) !== 2) || ($this->isHexadecimalOfBytes($parts[0], $this->config->rememberMeSelectorBytes) === false) || ($this->isHexadecimalOfBytes($parts[1], $this->config->rememberMeValidatorBytes) === false)) {
            $this->forgetCookie();
            return null;
        }
        return $parts;
    }

    private function isHexadecimalOfBytes(#[\SensitiveParameter] string $value, int $bytes): bool
    {
        return (strlen($value) === ($bytes * 2)) && ctype_xdigit($value);
    }

    private function forgetCookie(): void
    {
        if (array_key_exists($this->config->rememberMeCookieName, $this->request->cookie)) {
            $this->cookie->delete($this->config->rememberMeCookieName, $this->isSecure());
        }
    }

    private function getTokenHash(#[\SensitiveParameter] string $validator): string
    {
        return hash($this->config->rememberMeHashAlgorithm, $validator);
    }

    private function isSecure(): bool
    {
        return Communication::getCommunicationProtocol($this->request, $this->config) === CommunicationProtocol::https;
    }
}
