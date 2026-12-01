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

use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Encryptor;
use SismaFramework\Core\HelperClasses\Filter;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Security\Enumerations\SessionUnlockResult;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\PasswordInterface;
use SismaFramework\Security\Interfaces\Models\PasswordModelInterface;

/**
 *
 * @author Valentino de Lapa
 */
class SessionLock
{

    private Request $request;
    private Filter $filter;
    private Config $config;
    private PasswordModelInterface $passwordModelInterface;

    public function __construct(Request $request, Filter $filter = new Filter(), ?Config $customConfig = null)
    {
        $this->request = $request;
        $this->filter = $filter;
        $this->config = $customConfig ?? Config::getInstance();
    }

    public function setPasswordModelInterface(PasswordModelInterface $passwordModelInterface): void
    {
        $this->passwordModelInterface = $passwordModelInterface;
    }

    public function registerActivity(): void
    {
        if ($this->isLocked() === false) {
            $this->setSessionValue($this->config->sessionLockLastActivityKey, time());
        }
    }

    public function lock(): void
    {
        if ($this->isLocked() === false) {
            $this->setSessionValue($this->config->sessionLockKey, time());
        }
    }

    public function lockIfIdleFor(int $idleSecondsBeforeLock): void
    {
        if (($idleSecondsBeforeLock > 0) && $this->hasBeenIdleLongerThan($idleSecondsBeforeLock)) {
            $this->lock();
        }
    }

    public function isLocked(): bool
    {
        return $this->getSessionValue($this->config->sessionLockKey) !== null;
    }

    public function getSecondsSinceLock(): ?int
    {
        $lockedAt = $this->getSessionValue($this->config->sessionLockKey);
        return ($lockedAt === null) ? null : time() - (int) $lockedAt;
    }

    public function unlock(AuthenticableInterface $authenticableInterface): SessionUnlockResult
    {
        if ($this->isCsrfTokenValid() === false) {
            return SessionUnlockResult::invalidCsrfToken;
        }
        if ($this->getRemainingAttempts() <= 0) {
            return SessionUnlockResult::attemptsExhausted;
        }
        if ($this->isPasswordCorrect($authenticableInterface)) {
            $this->unsetSessionValue($this->config->sessionLockKey);
            $this->unsetSessionValue($this->config->sessionLockFailedAttemptsKey);
            $this->setSessionValue($this->config->sessionLockLastActivityKey, time());
            return SessionUnlockResult::unlocked;
        }
        $this->setSessionValue($this->config->sessionLockFailedAttemptsKey, $this->getFailedAttempts() + 1);
        return ($this->getRemainingAttempts() <= 0) ? SessionUnlockResult::attemptsExhausted : SessionUnlockResult::wrongPassword;
    }

    public function getRemainingAttempts(): int
    {
        return max(0, $this->config->sessionLockMaximumAttempts - $this->getFailedAttempts());
    }

    private function hasBeenIdleLongerThan(int $idleSeconds): bool
    {
        $lastActivity = $this->getSessionValue($this->config->sessionLockLastActivityKey);
        return ($lastActivity !== null) && ((time() - (int) $lastActivity) > $idleSeconds);
    }

    private function getFailedAttempts(): int
    {
        return (int) ($this->getSessionValue($this->config->sessionLockFailedAttemptsKey) ?? 0);
    }

    private function isCsrfTokenValid(): bool
    {
        $csrfTokenKey = $this->config->csrfTokenKey;
        $token = $this->request->input[$csrfTokenKey] ?? null;
        $expectedToken = $this->getSessionValue($csrfTokenKey);
        return ($expectedToken !== null) && $this->filter->isString($token) && hash_equals((string) $expectedToken, $token);
    }

    private function isPasswordCorrect(AuthenticableInterface $authenticableInterface): bool
    {
        $password = $this->request->input[$this->config->authenticationPasswordField] ?? null;
        if ($this->filter->isString($password) === false) {
            return false;
        }
        $passwordInterface = $this->passwordModelInterface->getPasswordByAuthenticableInterface($authenticableInterface);
        return ($passwordInterface instanceof PasswordInterface) && Encryptor::verifyBlowfishHash($password, $passwordInterface->password);
    }

    private function getSessionValue(string $key): mixed
    {
        return Session::hasItem($key) ? Session::getItem($key) : null;
    }

    private function setSessionValue(string $key, mixed $value): void
    {
        Session::setItem($key, $value);
    }

    private function unsetSessionValue(string $key): void
    {
        Session::unsetItem($key);
    }
}
