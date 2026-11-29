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
use SismaFramework\Core\HelperClasses\Cookie;
use SismaFramework\Core\HelperClasses\Filter;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Security\Exceptions\AuthenticationException;
use SismaFramework\Security\HttpClasses\RememberMeAuthentication;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\RememberMeInterface;
use SismaFramework\Security\Interfaces\Models\RememberMeModelInterface;
use SismaFramework\TestsApplication\Entities\RememberMe;

/**
 * @author Valentino de Lapa
 */
class RememberMeAuthenticationTest extends TestCase
{

    private const string COOKIE_NAME = 'rememberMeTest';
    private const int LIFETIME = 86400;
    private const string SELECTOR = 'abcdef0123456789abcdef01';
    private const string VALIDATOR = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
    private const string WRONG_VALIDATOR = 'ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff';

    private Request $requestStub;
    private Config $configStub;
    private AuthenticableInterface $authenticableStub;

    #[\Override]
    public function setUp(): void
    {
        $this->requestStub = $this->createStub(Request::class);
        $this->requestStub->server = [];
        $this->requestStub->input = [];
        $this->requestStub->cookie = [];
        $this->configStub = $this->createConfigStub(true);
        $this->authenticableStub = $this->createStub(AuthenticableInterface::class);
    }

    private function createConfigStub(bool $httpsIsForced): Config
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['authenticationRememberMeField', 'remember'],
                    ['rememberMeCookieName', self::COOKIE_NAME],
                    ['rememberMeLifetime', self::LIFETIME],
                    ['rememberMeSelectorBytes', 12],
                    ['rememberMeValidatorBytes', 32],
                    ['rememberMeHashAlgorithm', 'sha256'],
                    ['httpsIsForced', $httpsIsForced],
                    ['developmentEnvironment', true],
        ]);
        return $configStub;
    }

    private function presentCookie(string $validator = self::VALIDATOR, string $selector = self::SELECTOR): void
    {
        $this->requestStub->cookie = [self::COOKIE_NAME => $selector . ':' . $validator];
    }

    private function createRememberMeAuthentication(Cookie $cookie, RememberMeModelInterface $rememberMeModel): RememberMeAuthentication
    {
        $rememberMeAuthentication = new RememberMeAuthentication($this->requestStub, new Filter(), $this->createStub(Session::class), $cookie, $this->configStub);
        $rememberMeAuthentication->setRememberMeModelInterface($rememberMeModel);
        return $rememberMeAuthentication;
    }

    private function createRememberMe(string $expiration = '+1 day', string $validator = self::VALIDATOR): RememberMe
    {
        $rememberMe = $this->createStub(RememberMe::class);
        $rememberMe->method('getAuthenticableInterface')->willReturn($this->authenticableStub);
        $rememberMe->method('getTokenHash')->willReturn(hash('sha256', $validator));
        $rememberMe->method('getExpirationDate')->willReturn(new SismaDateTime($expiration));
        return $rememberMe;
    }

    public function testIsRememberMeRequested(): void
    {
        $rememberMeAuthentication = $this->createRememberMeAuthentication($this->createStub(Cookie::class), $this->createStub(RememberMeModelInterface::class));
        $this->assertFalse($rememberMeAuthentication->isRememberMeRequested());
        $this->requestStub->input = ['remember' => '0'];
        $this->assertFalse($rememberMeAuthentication->isRememberMeRequested());
        $this->requestStub->input = ['remember' => ['1']];
        $this->assertFalse($rememberMeAuthentication->isRememberMeRequested());
        $this->requestStub->input = ['remember' => '1'];
        $this->assertTrue($rememberMeAuthentication->isRememberMeRequested());
    }

    public function testRememberSavesOnlyTheHashAndSendsTheCookie(): void
    {
        $rememberMe = $this->createStub(RememberMe::class);
        $created = [];
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->expects($this->never())->method('getRememberMeInterfaceBySelector');
        $rememberMeModel->expects($this->once())
                ->method('createRememberMeInterface')
                ->willReturnCallback(function (AuthenticableInterface $authenticable, string $selector, string $tokenHash, SismaDateTime $expirationDate) use (&$created, $rememberMe) {
                    $created = [$authenticable, $selector, $tokenHash, $expirationDate];
                    return $rememberMe;
                });
        $cookieValue = null;
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->once())
                ->method('set')
                ->willReturnCallback(function (string $name, string $value, int $expires, bool $secure) use (&$cookieValue) {
                    $this->assertSame(self::COOKIE_NAME, $name);
                    $this->assertEqualsWithDelta(time() + self::LIFETIME, $expires, 5);
                    $this->assertTrue($secure);
                    $cookieValue = $value;
                    return true;
                });
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->once())->method('save')->with($rememberMe)->willReturn(true);
        $dataMapper->expects($this->never())->method('delete');
        $this->createRememberMeAuthentication($cookie, $rememberMeModel)->remember($this->authenticableStub, $dataMapper);
        [$selector, $validator] = explode(':', $cookieValue);
        $this->assertSame($this->authenticableStub, $created[0]);
        $this->assertSame($selector, $created[1]);
        $this->assertSame(24, strlen($selector));
        $this->assertSame(64, strlen($validator));
        $this->assertSame(hash('sha256', $validator), $created[2]);
        $this->assertNotSame($validator, $created[2]);
        $this->assertEqualsWithDelta(time() + self::LIFETIME, $created[3]->getTimestamp(), 5);
    }

    public function testRememberRevokesThePresentedValidToken(): void
    {
        $this->presentCookie();
        $presented = $this->createRememberMe();
        $replacement = $this->createStub(RememberMe::class);
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->expects($this->once())->method('getRememberMeInterfaceBySelector')->with(self::SELECTOR)->willReturn($presented);
        $rememberMeModel->method('createRememberMeInterface')->willReturn($replacement);
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->once())->method('delete')->with($presented)->willReturn(true);
        $dataMapper->expects($this->once())->method('save')->with($replacement)->willReturn(true);
        $this->createRememberMeAuthentication($this->createStub(Cookie::class), $rememberMeModel)->remember($this->authenticableStub, $dataMapper);
    }

    public function testRememberKeepsThePresentedTokenWithWrongValidator(): void
    {
        $this->presentCookie(self::WRONG_VALIDATOR);
        $rememberMeModel = $this->createStub(RememberMeModelInterface::class);
        $rememberMeModel->method('getRememberMeInterfaceBySelector')->willReturn($this->createRememberMe());
        $rememberMeModel->method('createRememberMeInterface')->willReturn($this->createStub(RememberMe::class));
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->never())->method('delete');
        $dataMapper->expects($this->once())->method('save')->willReturn(true);
        $this->createRememberMeAuthentication($this->createStub(Cookie::class), $rememberMeModel)->remember($this->authenticableStub, $dataMapper);
    }

    public function testCookieIsNotSecureOverHttp(): void
    {
        $this->configStub = $this->createConfigStub(false);
        $rememberMeModel = $this->createStub(RememberMeModelInterface::class);
        $rememberMeModel->method('createRememberMeInterface')->willReturn($this->createStub(RememberMe::class));
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->once())
                ->method('set')
                ->with(self::COOKIE_NAME, $this->anything(), $this->anything(), false);
        $this->createRememberMeAuthentication($cookie, $rememberMeModel)->remember($this->authenticableStub, $this->createStub(DataMapper::class));
    }

    public function testCheckRememberMeWithoutCookie(): void
    {
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->expects($this->never())->method('getRememberMeInterfaceBySelector');
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->never())->method('delete');
        $rememberMeAuthentication = $this->createRememberMeAuthentication($cookie, $rememberMeModel);
        $this->assertFalse($rememberMeAuthentication->checkRememberMe($this->createStub(DataMapper::class)));
        $this->expectException(AuthenticationException::class);
        $rememberMeAuthentication->getAuthenticableInterface();
    }

    public static function malformedCookieProvider(): array
    {
        return [
            'senza separatore' => ['abcdef0123456789abcdef01'],
            'tre parti' => [self::SELECTOR . ':' . self::VALIDATOR . ':00'],
            'non esadecimale' => [str_repeat('z', 24) . ':' . self::VALIDATOR],
            'selettore corto' => ['abc123:' . self::VALIDATOR],
            'validatore corto' => [self::SELECTOR . ':def456'],
            'validatore lungo' => [self::SELECTOR . ':' . self::VALIDATOR . '00'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('malformedCookieProvider')]
    public function testCheckRememberMeWithMalformedCookieDeletesIt(string $value): void
    {
        $this->requestStub->cookie = [self::COOKIE_NAME => $value];
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->expects($this->never())->method('getRememberMeInterfaceBySelector');
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->once())->method('delete')->with(self::COOKIE_NAME, true);
        $this->assertFalse($this->createRememberMeAuthentication($cookie, $rememberMeModel)->checkRememberMe($this->createStub(DataMapper::class)));
    }

    public function testCheckRememberMeWithUnknownSelectorKeepsTheCookie(): void
    {
        $this->presentCookie();
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->expects($this->once())->method('getRememberMeInterfaceBySelector')->with(self::SELECTOR)->willReturn(null);
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->never())->method('delete');
        $cookie->expects($this->never())->method('set');
        $this->assertFalse($this->createRememberMeAuthentication($cookie, $rememberMeModel)->checkRememberMe($this->createStub(DataMapper::class)));
    }

    public function testCheckRememberMeWithWrongValidatorRevokesAllTokens(): void
    {
        $this->presentCookie(self::WRONG_VALIDATOR);
        $attacked = $this->createRememberMe();
        $other = $this->createStub(RememberMe::class);
        $collection = new SismaCollection(RememberMeInterface::class);
        $collection->append($attacked);
        $collection->append($other);
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->method('getRememberMeInterfaceBySelector')->willReturn($attacked);
        $rememberMeModel->expects($this->once())
                ->method('getRememberMeInterfaceCollectionByAuthenticableInterface')
                ->with($this->authenticableStub)
                ->willReturn($collection);
        $rememberMeModel->expects($this->never())->method('createRememberMeInterface');
        $deleted = [];
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->exactly(2))
                ->method('delete')
                ->willReturnCallback(function ($entity) use (&$deleted) {
                    $deleted[] = $entity;
                    return true;
                });
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->once())->method('delete')->with(self::COOKIE_NAME, true);
        $rememberMeAuthentication = $this->createRememberMeAuthentication($cookie, $rememberMeModel);
        $this->assertFalse($rememberMeAuthentication->checkRememberMe($dataMapper));
        $this->assertSame([$attacked, $other], $deleted);
        $this->expectException(AuthenticationException::class);
        $rememberMeAuthentication->getAuthenticableInterface();
    }

    public function testCheckRememberMeWithExpiredTokenDeletesTokenAndCookie(): void
    {
        $this->presentCookie();
        $expired = $this->createRememberMe('-1 minute');
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->method('getRememberMeInterfaceBySelector')->willReturn($expired);
        $rememberMeModel->expects($this->never())->method('createRememberMeInterface');
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->once())->method('delete')->with($expired)->willReturn(true);
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->once())->method('delete')->with(self::COOKIE_NAME, true);
        $cookie->expects($this->never())->method('set');
        $this->assertFalse($this->createRememberMeAuthentication($cookie, $rememberMeModel)->checkRememberMe($dataMapper));
    }

    public function testCheckRememberMeWithValidTokenRotatesItKeepingTheExpiration(): void
    {
        $this->presentCookie();
        $valid = $this->createRememberMe('+3 days');
        $expirationTimestamp = $valid->getExpirationDate()->getTimestamp();
        $replacement = $this->createStub(RememberMe::class);
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->expects($this->once())->method('getRememberMeInterfaceBySelector')->with(self::SELECTOR)->willReturn($valid);
        $rememberMeModel->expects($this->once())
                ->method('createRememberMeInterface')
                ->willReturnCallback(function (AuthenticableInterface $authenticable, string $selector, string $tokenHash, SismaDateTime $expirationDate) use ($replacement, $expirationTimestamp) {
                    $this->assertSame($this->authenticableStub, $authenticable);
                    $this->assertNotSame(self::SELECTOR, $selector);
                    $this->assertNotSame(hash('sha256', self::VALIDATOR), $tokenHash);
                    $this->assertSame($expirationTimestamp, $expirationDate->getTimestamp());
                    return $replacement;
                });
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->once())->method('delete')->with($valid)->willReturn(true);
        $dataMapper->expects($this->once())->method('save')->with($replacement)->willReturn(true);
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->once())
                ->method('set')
                ->with(self::COOKIE_NAME, $this->logicalNot($this->identicalTo(self::SELECTOR . ':' . self::VALIDATOR)), $expirationTimestamp, true);
        $cookie->expects($this->never())->method('delete');
        $rememberMeAuthentication = $this->createRememberMeAuthentication($cookie, $rememberMeModel);
        $this->assertTrue($rememberMeAuthentication->checkRememberMe($dataMapper));
        $this->assertSame($this->authenticableStub, $rememberMeAuthentication->getAuthenticableInterface());
    }

    public function testCheckRememberMeFailsIfTheUsedTokenCannotBeDeleted(): void
    {
        $this->presentCookie();
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->method('getRememberMeInterfaceBySelector')->willReturn($this->createRememberMe());
        $rememberMeModel->expects($this->never())->method('createRememberMeInterface');
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->once())->method('delete')->willReturn(false);
        $dataMapper->expects($this->never())->method('save');
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->never())->method('set');
        $rememberMeAuthentication = $this->createRememberMeAuthentication($cookie, $rememberMeModel);
        $this->assertFalse($rememberMeAuthentication->checkRememberMe($dataMapper));
        $this->expectException(AuthenticationException::class);
        $rememberMeAuthentication->getAuthenticableInterface();
    }

    public function testForgetDeletesPresentedTokenAndCookie(): void
    {
        $this->presentCookie();
        $presented = $this->createRememberMe();
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->expects($this->once())->method('getRememberMeInterfaceBySelector')->with(self::SELECTOR)->willReturn($presented);
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->once())->method('delete')->with($presented)->willReturn(true);
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->once())->method('delete')->with(self::COOKIE_NAME, true);
        $this->createRememberMeAuthentication($cookie, $rememberMeModel)->forget($dataMapper);
    }

    public function testForgetWithWrongValidatorDeletesOnlyTheCookie(): void
    {
        $this->presentCookie(self::WRONG_VALIDATOR);
        $rememberMeModel = $this->createStub(RememberMeModelInterface::class);
        $rememberMeModel->method('getRememberMeInterfaceBySelector')->willReturn($this->createRememberMe());
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->never())->method('delete');
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->once())->method('delete')->with(self::COOKIE_NAME, true);
        $this->createRememberMeAuthentication($cookie, $rememberMeModel)->forget($dataMapper);
    }

    public function testForgetWithoutCookieDoesNothing(): void
    {
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->expects($this->never())->method('getRememberMeInterfaceBySelector');
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->never())->method('delete');
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->never())->method('delete');
        $this->createRememberMeAuthentication($cookie, $rememberMeModel)->forget($dataMapper);
    }

    public function testForgetAllDeletesEveryTokenOfTheAuthenticableAndKeepsTheCookie(): void
    {
        $this->presentCookie();
        $first = $this->createStub(RememberMe::class);
        $second = $this->createStub(RememberMe::class);
        $collection = new SismaCollection(RememberMeInterface::class);
        $collection->append($first);
        $collection->append($second);
        $rememberMeModel = $this->createMock(RememberMeModelInterface::class);
        $rememberMeModel->expects($this->once())
                ->method('getRememberMeInterfaceCollectionByAuthenticableInterface')
                ->with($this->authenticableStub)
                ->willReturn($collection);
        $dataMapper = $this->createMock(DataMapper::class);
        $dataMapper->expects($this->exactly(2))->method('delete')->willReturn(true);
        $cookie = $this->createMock(Cookie::class);
        $cookie->expects($this->never())->method('delete');
        $this->createRememberMeAuthentication($cookie, $rememberMeModel)->forgetAll($this->authenticableStub, $dataMapper);
    }
}
