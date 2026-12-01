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

namespace SismaFramework\Tests\Security\HttpClasses;

use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Encryptor;
use SismaFramework\Core\HelperClasses\Filter;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Security\Enumerations\SessionUnlockResult;
use SismaFramework\Security\HttpClasses\SessionLock;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Models\PasswordModelInterface;
use SismaFramework\TestsApplication\Entities\Password;

/**
 * @author Valentino de Lapa
 */
class SessionLockTest extends TestCase
{

    private const string LOCK_KEY = 'lockedAt';
    private const string LAST_ACTIVITY_KEY = 'lastActivity';
    private const string FAILED_ATTEMPTS_KEY = 'failedAttempts';

    private Request $requestStub;
    private Config $configStub;
    private AuthenticableInterface $authenticableStub;

    #[\Override]
    public function setUp(): void
    {
        $_SESSION = ['csrfToken' => 'token-di-prova'];
        $this->requestStub = $this->createStub(Request::class);
        $this->requestStub->server = ['REQUEST_METHOD' => 'POST'];
        $this->requestStub->input = [];
        $this->requestStub->request = [];
        $this->configStub = $this->createStub(Config::class);
        $this->configStub->method('__get')
                ->willReturnMap([
                    ['sessionLockKey', self::LOCK_KEY],
                    ['sessionLockLastActivityKey', self::LAST_ACTIVITY_KEY],
                    ['sessionLockFailedAttemptsKey', self::FAILED_ATTEMPTS_KEY],
                    ['sessionLockMaximumAttempts', 3],
                    ['csrfTokenKey', 'csrfToken'],
                    ['authenticationPasswordField', 'password'],
                    ['blowfishHashWorkload', 4],
        ]);
        $this->authenticableStub = $this->createStub(AuthenticableInterface::class);
    }

    #[\Override]
    public function tearDown(): void
    {
        $_SESSION = [];
    }

    private function createSessionLock(): SessionLock
    {
        $password = $this->createStub(Password::class);
        $password->method('__get')->willReturn(Encryptor::getBlowfishHash('password-giusta', $this->configStub));
        $passwordModel = $this->createStub(PasswordModelInterface::class);
        $passwordModel->method('getPasswordByAuthenticableInterface')->willReturn($password);
        $sessionLock = new SessionLock($this->requestStub, new Filter(), $this->configStub);
        $sessionLock->setPasswordModelInterface($passwordModel);
        return $sessionLock;
    }

    private function submit(string $password, string $csrfToken = 'token-di-prova'): void
    {
        $this->requestStub->input = ['csrfToken' => $csrfToken, 'password' => $password];
    }

    public function testNewSessionIsNotLocked(): void
    {
        $sessionLock = $this->createSessionLock();
        $sessionLock->lockIfIdleFor(60);
        $this->assertFalse($sessionLock->isLocked());
        $this->assertNull($sessionLock->getSecondsSinceLock());
    }

    public function testRegisterActivityRecordsTheActivity(): void
    {
        $this->createSessionLock()->registerActivity();
        $this->assertEqualsWithDelta(time(), $_SESSION[self::LAST_ACTIVITY_KEY], 2);
    }

    public function testIdleSessionIsLocked(): void
    {
        $_SESSION[self::LAST_ACTIVITY_KEY] = time() - 61;
        $sessionLock = $this->createSessionLock();
        $this->assertFalse($sessionLock->isLocked());
        $sessionLock->lockIfIdleFor(60);
        $this->assertTrue($sessionLock->isLocked());
        $this->assertArrayHasKey(self::LOCK_KEY, $_SESSION);
    }

    public function testActiveSessionIsNotLocked(): void
    {
        $_SESSION[self::LAST_ACTIVITY_KEY] = time() - 59;
        $sessionLock = $this->createSessionLock();
        $sessionLock->lockIfIdleFor(60);
        $this->assertFalse($sessionLock->isLocked());
    }

    public function testZeroIdleSecondsDisablesTheAutomaticLock(): void
    {
        $_SESSION[self::LAST_ACTIVITY_KEY] = time() - 100000;
        $sessionLock = $this->createSessionLock();
        $sessionLock->lockIfIdleFor(0);
        $this->assertFalse($sessionLock->isLocked());
    }

    public function testRegisterActivityDoesNotUnlock(): void
    {
        $sessionLock = $this->createSessionLock();
        $sessionLock->lock();
        $sessionLock->registerActivity();
        $this->assertTrue($sessionLock->isLocked());
        $this->assertArrayNotHasKey(self::LAST_ACTIVITY_KEY, $_SESSION);
    }

    public function testLockKeepsTheOriginalLockTime(): void
    {
        $_SESSION[self::LOCK_KEY] = time() - 300;
        $sessionLock = $this->createSessionLock();
        $sessionLock->lock();
        $this->assertEqualsWithDelta(300, $sessionLock->getSecondsSinceLock(), 2);
    }

    public function testUnlockWithCorrectPassword(): void
    {
        $_SESSION[self::LOCK_KEY] = time() - 10;
        $_SESSION[self::FAILED_ATTEMPTS_KEY] = 2;
        $this->submit('password-giusta');
        $sessionLock = $this->createSessionLock();
        $this->assertSame(SessionUnlockResult::unlocked, $sessionLock->unlock($this->authenticableStub));
        $this->assertFalse($sessionLock->isLocked());
        $this->assertArrayNotHasKey(self::FAILED_ATTEMPTS_KEY, $_SESSION);
        $this->assertEqualsWithDelta(time(), $_SESSION[self::LAST_ACTIVITY_KEY], 2);
        $this->assertSame(3, $sessionLock->getRemainingAttempts());
    }

    public function testUnlockWithInvalidCsrfTokenDoesNotCountTheAttempt(): void
    {
        $_SESSION[self::LOCK_KEY] = time();
        $this->submit('password-giusta', 'token-falso');
        $sessionLock = $this->createSessionLock();
        $this->assertSame(SessionUnlockResult::invalidCsrfToken, $sessionLock->unlock($this->authenticableStub));
        $this->assertTrue($sessionLock->isLocked());
        $this->assertSame(3, $sessionLock->getRemainingAttempts());
    }

    public function testWrongPasswordsExhaustTheAttempts(): void
    {
        $_SESSION[self::LOCK_KEY] = time();
        $this->submit('password-sbagliata');
        $sessionLock = $this->createSessionLock();
        $this->assertSame(SessionUnlockResult::wrongPassword, $sessionLock->unlock($this->authenticableStub));
        $this->assertSame(2, $sessionLock->getRemainingAttempts());
        $this->assertSame(SessionUnlockResult::wrongPassword, $sessionLock->unlock($this->authenticableStub));
        $this->assertSame(SessionUnlockResult::attemptsExhausted, $sessionLock->unlock($this->authenticableStub));
        $this->assertSame(0, $sessionLock->getRemainingAttempts());
        $this->submit('password-giusta');
        $this->assertSame(SessionUnlockResult::attemptsExhausted, $sessionLock->unlock($this->authenticableStub), 'Esauriti i tentativi neanche la password giusta sblocca');
        $this->assertTrue($sessionLock->isLocked());
    }

    public function testUnlockWithoutPasswordField(): void
    {
        $_SESSION[self::LOCK_KEY] = time();
        $this->requestStub->input = ['csrfToken' => 'token-di-prova'];
        $this->assertSame(SessionUnlockResult::wrongPassword, $this->createSessionLock()->unlock($this->authenticableStub));
    }
}
