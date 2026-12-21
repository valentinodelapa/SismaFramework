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
use SismaFramework\Core\HelperClasses\Filter;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HelperClasses\Encryptor;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Security\Exceptions\AuthenticationException;
use SismaFramework\Security\HttpClasses\Authentication;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\MultiFactorInterface;
use SismaFramework\Security\Interfaces\Entities\MultiFactorRecoveryInterface;
use SismaFramework\Security\Interfaces\Models\AuthenticableModelInterface;
use SismaFramework\Security\Interfaces\Models\MultiFactorModelInterface;
use SismaFramework\Security\Interfaces\Models\MultiFactorRecoveryModelInterface;
use SismaFramework\Security\Interfaces\Models\PasswordModelInterface;
use SismaFramework\Security\Interfaces\Wrappers\MultiFactorWrapperInterface;
use SismaFramework\TestsApplication\Entities\MultiFactorRecovery;
use SismaFramework\TestsApplication\Entities\Password;

/**
 * Description of AuthenticationTest
 *
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class AuthenticationTest extends TestCase
{

    private Config $configStub;
    private DataMapper $dataMapperMock;
    private Authentication $authentication;
    private Filter $filterMock;
    private Session $sessionMock;
    private AuthenticableInterface $authenticableInterfaceMock;
    private MultiFactorInterface $multiFactorInterfaceMock;
    private MultiFactorRecovery $multiFactorRecoveryMock;
    private Password $passwordMock;
    private AuthenticableModelInterface $authenticableModelInterfaceMock;
    private MultiFactorModelInterface $multiFactorModelInterfaceMock;
    private MultiFactorRecoveryModelInterface $multiFactorRecoveryModelInterfaceMock;
    private MultiFactorWrapperInterface $multiFactorWrapperInterfaceMock;
    private PasswordModelInterface $passwordModelInterfaceMock;
    private Request $requestMock;

    public function setUp(): void
    {
        $this->configStub = $this->createStub(Config::class);
        $this->configStub->method('__get')
                ->willReturnMap([
                    ['blowfishHashWorkload', 10],
                    ['csrfTokenKey', 'csrfToken'],
                    ['authenticationIdentifierField', 'identifier'],
                    ['authenticationPasswordField', 'password'],
                    ['authenticationMultiFactorCodeField', 'code'],
        ]);
        $this->authenticableInterfaceMock = $this->createStub(AuthenticableInterface::class);
        $this->multiFactorInterfaceMock = $this->createStub(MultiFactorInterface::class);
        $this->requestMock = $this->createStub(Request::class);
        $this->requestMock->server['REQUEST_METHOD'] = 'POST';
        $this->requestMock->input = [];
    }

    private function configureMock(bool $dataMapper,
            bool $session,
            bool $filter,
            bool $multiFactorRecovery,
            bool $password,
            bool $authenticableModelInterface,
            bool $multiFactorModelInterface,
            bool $multiFactorRecoveryModelInterface,
            bool $passwordModelInterface,
            bool $multiFactorWrapperInterface
    )
    {
        if ($dataMapper) {
            $this->dataMapperMock = $this->getMockBuilder(DataMapper::class)
                    ->disableOriginalConstructor()
                    ->getMock();
        } else {
            $this->dataMapperMock = $this->createStub(DataMapper::class);
        }
        if ($session) {
            $this->sessionMock = $this->createMock(Session::class);
        } else {
            $this->sessionMock = $this->createStub(Session::class);
        }
        if ($filter) {
            $this->filterMock = $this->createMock(Filter::class);
        } else {
            $this->filterMock = $this->createStub(Filter::class);
        }
        if ($multiFactorRecovery) {
            $this->multiFactorRecoveryMock = $this->createMock(MultiFactorRecovery::class);
        } else {
            $this->multiFactorRecoveryMock = $this->createStub(MultiFactorRecovery::class);
        }
        if ($password) {
            $this->passwordMock = $this->createMock(Password::class);
        } else {
            $this->passwordMock = $this->createStub(Password::class);
        }
        if ($authenticableModelInterface) {
            $this->authenticableModelInterfaceMock = $this->createMock(AuthenticableModelInterface::class);
        } else {
            $this->authenticableModelInterfaceMock = $this->createStub(AuthenticableModelInterface::class);
        }
        if ($multiFactorModelInterface) {
            $this->multiFactorModelInterfaceMock = $this->createMock(MultiFactorModelInterface::class);
        } else {
            $this->multiFactorModelInterfaceMock = $this->createStub(MultiFactorModelInterface::class);
        }
        if ($multiFactorRecoveryModelInterface) {
            $this->multiFactorRecoveryModelInterfaceMock = $this->createMock(MultiFactorRecoveryModelInterface::class);
        } else {
            $this->multiFactorRecoveryModelInterfaceMock = $this->createStub(MultiFactorRecoveryModelInterface::class);
        }
        if ($passwordModelInterface) {
            $this->passwordModelInterfaceMock = $this->createMock(PasswordModelInterface::class);
        } else {
            $this->passwordModelInterfaceMock = $this->createStub(PasswordModelInterface::class);
        }
        if ($multiFactorWrapperInterface) {
            $this->multiFactorWrapperInterfaceMock = $this->createMock(MultiFactorWrapperInterface::class);
        } else {
            $this->multiFactorWrapperInterfaceMock = $this->createStub(MultiFactorWrapperInterface::class);
        }
        $this->authentication = new Authentication($this->requestMock, $this->filterMock, $this->sessionMock, $this->configStub);
        $this->authentication->setAuthenticableModelInterface($this->authenticableModelInterfaceMock);
        $this->authentication->setPasswordModelInterface($this->passwordModelInterfaceMock);
        $this->authentication->setMultiFactorModelInterface($this->multiFactorModelInterfaceMock);
        $this->authentication->setMultiFactorRecoveryModelInterface($this->multiFactorRecoveryModelInterfaceMock);
        $this->authentication->setMultiFactorWrapperInterface($this->multiFactorWrapperInterfaceMock);
    }

    public function testCheckAuthenticable()
    {
        $this->configureMock(false, false, true, false, true, true, false, false, true, false);
        $matcherOne = $this->exactly(5);
        $this->filterMock->expects($matcherOne)
                ->method('isString')
                ->willReturnCallback(function ($name) use ($matcherOne) {
                    switch ($matcherOne->numberOfInvocations()) {
                        case 5:
                            $this->assertEquals('password-test', $name);
                            break;
                        default:
                            $this->assertEquals('identifier-test', $name);
                            break;
                    }
                    switch ($matcherOne->numberOfInvocations()) {
                        case 1:
                            return false;
                        default:
                            return true;
                    }
                });
        $matcherTwo = $this->exactly(3);
        $this->authenticableModelInterfaceMock->expects($matcherTwo)
                ->method('getValidAuthenticableInterfaceByIdentifier')
                ->willReturnCallback(function ($authenticableInterface) use ($matcherTwo) {
                    $this->assertEquals('identifier-test', $authenticableInterface);
                    switch ($matcherTwo->numberOfInvocations()) {
                        case 1:
                            return null;
                        default:
                            return $this->authenticableInterfaceMock;
                    }
                });

        $this->passwordModelInterfaceMock->expects($this->once())
                ->method('getPasswordByAuthenticableInterface')
                ->with($this->authenticableInterfaceMock)
                ->willReturn($this->passwordMock);
        $this->passwordMock->expects($this->once())
                ->method('__get')
                ->with('password')
                ->willReturn(Encryptor::getBlowfishHash('password-test', $this->configStub));
        $this->requestMock->input['csrfToken'] = 'csfr-token-test';
        $this->assertFalse($this->authentication->checkAuthenticable(true));
        $this->assertFalse($this->authentication->checkAuthenticable(true));
        $this->requestMock->input['identifier'] = 'identifier-test';
        $this->assertFalse($this->authentication->checkAuthenticable(false));
        $this->assertFalse($this->authentication->checkAuthenticable(false));
        $this->assertFalse($this->authentication->checkAuthenticable(false));
        $this->requestMock->input['password'] = 'password-test';
        $this->assertTrue($this->authentication->checkAuthenticable(false));
    }

    public function testCheckAuthenticableUsesConfiguredFieldNames()
    {
        $configStub = $this->createConfigStubWith(['authenticationIdentifierField' => 'email', 'authenticationPasswordField' => 'secret']);
        $authenticableModelStub = $this->createStub(AuthenticableModelInterface::class);
        $authenticableModelStub->method('getValidAuthenticableInterfaceByIdentifier')
                ->willReturn($this->authenticableInterfaceMock);
        $passwordStub = $this->createStub(Password::class);
        $passwordStub->method('__get')
                ->willReturn(Encryptor::getBlowfishHash('password-test', $configStub));
        $passwordModelStub = $this->createStub(PasswordModelInterface::class);
        $passwordModelStub->method('getPasswordByAuthenticableInterface')
                ->willReturn($passwordStub);
        $authentication = new Authentication($this->requestMock, $this->createFilterAcceptingStrings(), $this->createStub(Session::class), $configStub);
        $authentication->setAuthenticableModelInterface($authenticableModelStub);
        $authentication->setPasswordModelInterface($passwordModelStub);

        $this->requestMock->input = ['identifier' => 'identifier-test', 'password' => 'password-test'];
        $this->assertFalse($authentication->checkAuthenticable(false));
        $this->requestMock->input = ['email' => 'identifier-test', 'secret' => 'password-test'];
        $this->assertTrue($authentication->checkAuthenticable(false));
    }

    public function testCheckMultiFactorUsesConfiguredFieldName()
    {
        $configStub = $this->createConfigStubWith(['authenticationMultiFactorCodeField' => 'otp']);
        $multiFactorModelStub = $this->createStub(MultiFactorModelInterface::class);
        $multiFactorModelStub->method('getLastActiveMultiFactorByAuthenticableInterface')
                ->willReturn($this->multiFactorInterfaceMock);
        $multiFactorWrapperStub = $this->createStub(MultiFactorWrapperInterface::class);
        $multiFactorWrapperStub->method('testCodeForLogin')
                ->willReturnCallback(fn(MultiFactorInterface $multiFactorInterface, string $code) => $code === '123456');
        $authentication = new Authentication($this->requestMock, $this->createFilterAcceptingStrings(), $this->createStub(Session::class), $configStub);
        $authentication->setMultiFactorModelInterface($multiFactorModelStub);
        $authentication->setMultiFactorWrapperInterface($multiFactorWrapperStub);

        $this->requestMock->input = ['code' => '123456'];
        $this->assertFalse($authentication->checkMultiFactor($this->authenticableInterfaceMock, $this->createStub(DataMapper::class)));
        $this->requestMock->input = ['otp' => '123456'];
        $this->assertTrue($authentication->checkMultiFactor($this->authenticableInterfaceMock, $this->createStub(DataMapper::class)));
    }

    public function testMultiFactorCodeIsHiddenFromExceptionTrace()
    {
        $multiFactorRecoveryModelStub = $this->createStub(MultiFactorRecoveryModelInterface::class);
        $multiFactorRecoveryModelStub->method('getMultiFactorRecoveryInterfaceCollectionByMultiFactorInterface')
                ->willReturnCallback(fn() => throw new \RuntimeException('Recovery codes unavailable'));
        $multiFactorModelStub = $this->createStub(MultiFactorModelInterface::class);
        $multiFactorModelStub->method('getLastActiveMultiFactorByAuthenticableInterface')
                ->willReturn($this->multiFactorInterfaceMock);
        $authentication = new Authentication($this->requestMock, $this->createFilterAcceptingStrings(), $this->createStub(Session::class), $this->createConfigStubWith(['authenticationMultiFactorCodeField' => 'code']));
        $authentication->setMultiFactorModelInterface($multiFactorModelStub);
        $authentication->setMultiFactorRecoveryModelInterface($multiFactorRecoveryModelStub);
        $authentication->setMultiFactorWrapperInterface($this->createStub(MultiFactorWrapperInterface::class));
        $this->requestMock->input = ['code' => '123456'];

        $previousIgnoreArgs = ini_set('zend.exception_ignore_args', '0');
        try {
            $authentication->checkMultiFactor($this->authenticableInterfaceMock, $this->createStub(DataMapper::class));
            $this->fail('Expected RuntimeException');
        } catch (\RuntimeException $exception) {
            $argumentsByFunction = array_column($exception->getTrace(), 'args', 'function');
        } finally {
            ini_set('zend.exception_ignore_args', $previousIgnoreArgs);
        }
        $this->assertInstanceOf(\SensitiveParameterValue::class, $argumentsByFunction['checkMultiFactorRecovery'][1]);
        $this->assertInstanceOf(\SensitiveParameterValue::class, $argumentsByFunction['switchMultiFactorOptions'][1]);
    }

    private function createConfigStubWith(array $customValues): Config
    {
        $values = array_merge([
            'blowfishHashWorkload' => 10,
            'csrfTokenKey' => 'csrfToken',
            'authenticationIdentifierField' => 'identifier',
            'authenticationPasswordField' => 'password',
            'authenticationMultiFactorCodeField' => 'code',
                ], $customValues);
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnCallback(fn(string $name) => $values[$name]);
        return $configStub;
    }

    private function createFilterAcceptingStrings(): Filter
    {
        $filterStub = $this->createStub(Filter::class);
        $filterStub->method('isString')
                ->willReturn(true);
        return $filterStub;
    }

    public function testCheckCsrfTokenUsesConfiguredKey()
    {
        $configStub = $this->createConfigStubWith(['csrfTokenKey' => 'antiForgeryToken']);
        $sessionStub = $this->createStub(Session::class);
        $sessionStub->method('__isset')
                ->willReturnCallback(fn(string $name) => $name === 'antiForgeryToken');
        $sessionStub->method('__get')
                ->willReturnCallback(fn(string $name) => ($name === 'antiForgeryToken') ? 'token-value' : null);
        $authentication = new Authentication($this->requestMock, $this->createFilterAcceptingStrings(), $sessionStub, $configStub);

        $this->requestMock->input = ['csrfToken' => 'token-value'];
        $this->assertFalse($authentication->checkCsrfToken());
        $this->requestMock->input = ['antiForgeryToken' => 'token-value'];
        $this->assertTrue($authentication->checkCsrfToken());
    }

    public function testCheckCsrfToken()
    {
        $this->configureMock(false, true, true, false, false, false, false, false, false, false);
        $matcherOne = $this->exactly(5);
        $this->sessionMock->expects($matcherOne)
                ->method('__isset')
                ->willReturnCallback(function ($name) use ($matcherOne) {
                    $this->assertEquals('csrfToken', $name);
                    switch ($matcherOne->numberOfInvocations()) {
                        case 1:
                            return false;
                        default:
                            return true;
                    }
                });
        $matcherTwo = $this->exactly(3);
        $this->filterMock->expects($matcherTwo)
                ->method('isString')
                ->willReturnCallback(function ($name) use ($matcherTwo) {
                    $this->assertEquals('csfr-token-test', $name);
                    switch ($matcherTwo->numberOfInvocations()) {
                        case 1:
                            return false;
                        default:
                            return true;
                    }
                });
        $matcherThree = $this->exactly(2);
        $this->sessionMock->expects($matcherThree)
                ->method('__get')
                ->willReturnCallback(function ($name) use ($matcherThree) {
                    $this->assertEquals('csrfToken', $name);
                    switch ($matcherThree->numberOfInvocations()) {
                        case 1:
                            return 'fake-csfr-token-test';
                        case 2:
                            return 'csfr-token-test';
                    }
                });
        $this->assertFalse($this->authentication->checkCsrfToken($this->sessionMock));
        $this->requestMock->input = [];
        $this->assertFalse($this->authentication->checkCsrfToken($this->sessionMock));
        $this->requestMock->input['csrfToken'] = 'csfr-token-test';
        $this->assertFalse($this->authentication->checkCsrfToken($this->sessionMock));
        $this->assertFalse($this->authentication->checkCsrfToken($this->sessionMock));
        $this->assertTrue($this->authentication->checkCsrfToken($this->sessionMock));
    }

    public function testCheckPassword()
    {
        $this->configureMock(false, false, true, false, true, false, false, false, true, false);
        $matcherOne = $this->exactly(4);
        $this->filterMock->expects($matcherOne)
                ->method('isString')
                ->willReturnCallback(function ($name) use ($matcherOne) {
                    $this->assertEquals('password-test', $name);
                    switch ($matcherOne->numberOfInvocations()) {
                        case 1:
                            return false;
                        default:
                            return true;
                    }
                });
        $matcherTwo = $this->exactly(3);
        $this->passwordModelInterfaceMock->expects($matcherTwo)
                ->method('getPasswordByAuthenticableInterface')
                ->willReturnCallback(function ($authenticableInterface) use ($matcherTwo) {
                    $this->assertEquals($this->authenticableInterfaceMock, $authenticableInterface);
                    switch ($matcherTwo->numberOfInvocations()) {
                        case 1:
                            return null;
                        default:
                            return $this->passwordMock;
                    }
                });
        $matcherThree = $this->exactly(2);
        $this->passwordMock->expects($matcherThree)
                ->method('__get')
                ->willReturnCallback(function ($name) use ($matcherThree) {
                    $this->assertEquals('password', $name);
                    switch ($matcherThree->numberOfInvocations()) {
                        case 1:
                            return Encryptor::getBlowfishHash('fake-password-test', $this->configStub);
                        default :
                            return Encryptor::getBlowfishHash('password-test', $this->configStub);
                    }
                });
        $this->requestMock->input = [];
        $this->assertFalse($this->authentication->checkPassword($this->authenticableInterfaceMock));
        $this->requestMock->input['password'] = 'password-test';
        $this->assertFalse($this->authentication->checkPassword($this->authenticableInterfaceMock));
        $this->assertFalse($this->authentication->checkPassword($this->authenticableInterfaceMock));
        $this->assertFalse($this->authentication->checkPassword($this->authenticableInterfaceMock));
        $this->assertTrue($this->authentication->checkPassword($this->authenticableInterfaceMock));
    }

    public function testCheckMultiFactor()
    {
        $this->configureMock(true, false, true, true, false, false, true, true, false, true);
        $matcherOne = $this->exactly(5);
        $this->filterMock->expects($matcherOne)
                ->method('isString')
                ->willReturnCallback(function ($name) use ($matcherOne) {
                    $this->assertEquals('code-test', $name);
                    switch ($matcherOne->numberOfInvocations()) {
                        case 1:
                            return false;
                        default:
                            return true;
                    }
                });
        $matcherTwo = $this->exactly(4);
        $this->multiFactorModelInterfaceMock->expects($matcherTwo)
                ->method('getLastActiveMultiFactorByAuthenticableInterface')
                ->willReturnCallback(function ($authenticableInterface) use ($matcherTwo) {
                    $this->assertEquals($this->authenticableInterfaceMock, $authenticableInterface);
                    switch ($matcherTwo->numberOfInvocations()) {
                        case 1:
                            return null;
                        default:
                            return $this->multiFactorInterfaceMock;
                    }
                });
        $matcherThree = $this->exactly(3);
        $this->multiFactorWrapperInterfaceMock->expects($matcherThree)
                ->method('testCodeForLogin')
                ->willReturnCallback(function ($multiFactorInterface, $code) use ($matcherThree) {
                    $this->assertEquals($multiFactorInterface, $this->multiFactorInterfaceMock);
                    $this->assertEquals('code-test', $code);
                    switch ($matcherThree->numberOfInvocations()) {
                        case 1:
                            return true;
                        default:
                            return false;
                    }
                });
        $matcherFour = $this->exactly(2);
        $this->multiFactorRecoveryModelInterfaceMock->expects($matcherFour)
                ->method('getMultiFactorRecoveryInterfaceCollectionByMultiFactorInterface')
                ->willReturnCallback(function ($multiFactorInterface) use ($matcherFour) {
                    $this->assertEquals($multiFactorInterface, $this->multiFactorInterfaceMock);
                    switch ($matcherFour->numberOfInvocations()) {
                        case 1:
                            $multiFactorRecoveryCollection = new SismaCollection(MultiFactorRecoveryInterface::class);
                            $multiFactorRecoveryCollection->append($this->multiFactorRecoveryMock);
                            return $multiFactorRecoveryCollection;
                        default:
                            return new SismaCollection(MultiFactorRecoveryInterface::class);
                    }
                });
        $this->multiFactorRecoveryMock->expects($this->once())
                ->method('__get')
                ->with('token')
                ->willReturn(Encryptor::getBlowfishHash('code-test', $this->configStub));
        $this->dataMapperMock->expects($this->once())
                ->method('delete')
                ->with($this->multiFactorRecoveryMock)
                ->willReturn(true);
        $this->requestMock->input = [];
        $this->assertFalse($this->authentication->checkMultiFactor($this->authenticableInterfaceMock, $this->dataMapperMock));
        $this->requestMock->input['code'] = 'code-test';
        $this->assertFalse($this->authentication->checkMultiFactor($this->authenticableInterfaceMock, $this->dataMapperMock));
        $this->assertFalse($this->authentication->checkMultiFactor($this->authenticableInterfaceMock, $this->dataMapperMock));
        $this->assertTrue($this->authentication->checkMultiFactor($this->authenticableInterfaceMock, $this->dataMapperMock));
        $this->multiFactorRecoveryMock->token = Encryptor::getBlowfishHash('code-test', $this->configStub);
        $this->assertTrue($this->authentication->checkMultiFactor($this->authenticableInterfaceMock, $this->dataMapperMock));
        $this->assertFalse($this->authentication->checkMultiFactor($this->authenticableInterfaceMock, $this->dataMapperMock));
    }

    public function testCheckMultiFactorRecovery()
    {
        $this->configureMock(true, false, false, true, false, false, false, true, false, false);
        $matcherOne = $this->exactly(3);
        $this->multiFactorRecoveryModelInterfaceMock->expects($matcherOne)
                ->method('getMultiFactorRecoveryInterfaceCollectionByMultiFactorInterface')
                ->willReturnCallback(function ($multiFactorInterface) use ($matcherOne) {
                    $this->assertEquals($multiFactorInterface, $this->multiFactorInterfaceMock);
                    switch ($matcherOne->numberOfInvocations()) {
                        case 1:
                            return new SismaCollection(MultiFactorRecoveryInterface::class);
                        default:
                            $multiFactorRecoveryCollection = new SismaCollection(MultiFactorRecoveryInterface::class);
                            $multiFactorRecoveryCollection->append($this->multiFactorRecoveryMock);
                            return $multiFactorRecoveryCollection;
                    }
                });
        $matcherTwo = $this->exactly(2);
        $this->multiFactorRecoveryMock->expects($matcherTwo)
                ->method('__get')
                ->willReturnCallback(function ($name) use ($matcherTwo) {
                    $this->assertEquals('token', $name);
                    switch ($matcherTwo->numberOfInvocations()) {
                        case 1:
                            return Encryptor::getBlowfishHash('fake-code-test', $this->configStub);
                        case 2:
                            return Encryptor::getBlowfishHash('code-test', $this->configStub);
                    }
                });
        $this->dataMapperMock->expects($this->once())
                ->method('delete')
                ->with($this->multiFactorRecoveryMock)
                ->willReturn(true);
        $this->assertFalse($this->authentication->checkMultiFactorRecovery($this->multiFactorInterfaceMock, 'code-test', $this->dataMapperMock));
        $this->assertFalse($this->authentication->checkMultiFactorRecovery($this->multiFactorInterfaceMock, 'code-test', $this->dataMapperMock));
        $this->assertTrue($this->authentication->checkMultiFactorRecovery($this->multiFactorInterfaceMock, 'code-test', $this->dataMapperMock));
    }

    public function testGetAuthenticableInterfaceWithException()
    {
        $this->configureMock(false, false, false, false, false, false, false, false, false, false);
        $this->expectException(AuthenticationException::class);
        $this->assertEquals($this->authenticableInterfaceMock, $this->authentication->getAuthenticableInterface());
    }

    public function testGetAuthenticableInterface()
    {
        $this->configureMock(false, false, true, false, true, true, false, false, true, false);
        $matcher = $this->exactly(2);
        $this->filterMock->expects($matcher)
                ->method('isString')
                ->willReturnCallback(function ($name) use ($matcher) {
                    switch ($matcher->numberOfInvocations()) {
                        case 1:
                            $this->assertEquals('identifier-test', $name);
                            break;
                        default:
                            $this->assertEquals('password-test', $name);
                            break;
                    }
                    return true;
                });
        $this->authenticableModelInterfaceMock->expects($this->once())
                ->method('getValidAuthenticableInterfaceByIdentifier')
                ->with('identifier-test')
                ->willReturn($this->authenticableInterfaceMock);
        $this->passwordModelInterfaceMock->expects($this->once())
                ->method('getPasswordByAuthenticableInterface')
                ->with($this->authenticableInterfaceMock)
                ->willReturn($this->passwordMock);
        $this->passwordMock->expects($this->once())
                ->method('__get')
                ->with('password')
                ->willReturn(Encryptor::getBlowfishHash('password-test', $this->configStub));
        $this->requestMock->input['csrfToken'] = 'csfr-token-test';
        $this->requestMock->input['identifier'] = 'identifier-test';
        $this->requestMock->input['password'] = 'password-test';
        $this->assertTrue($this->authentication->checkAuthenticable(false));
        $this->assertEquals($this->authenticableInterfaceMock, $this->authentication->getAuthenticableInterface());
    }
}
