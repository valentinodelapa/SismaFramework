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

use SismaFramework\Core\Enumerations\RequestType;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Encryptor;
use SismaFramework\Core\HelperClasses\Filter;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\Traits\SubmittableTrait;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Security\BaseClasses\BaseAuthentication;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\MultiFactorInterface;
use SismaFramework\Security\Interfaces\Entities\PasswordInterface;
use SismaFramework\Security\Interfaces\Models\AuthenticableModelInterface;
use SismaFramework\Security\Interfaces\Models\MultiFactorModelInterface;
use SismaFramework\Security\Interfaces\Models\MultiFactorRecoveryModelInterface;
use SismaFramework\Security\Interfaces\Models\PasswordModelInterface;
use SismaFramework\Security\Interfaces\Wrappers\MultiFactorWrapperInterface;

/**
 *
 * @author Valentino de Lapa
 */
class Authentication extends BaseAuthentication
{
    use SubmittableTrait;

    private MultiFactorModelInterface $multiFactorModelInterface;
    private MultiFactorRecoveryModelInterface $multiFactorRecoveryModelInterface;
    private MultiFactorWrapperInterface $multiFactorWrapperInterface;
    private RequestType $requestType;
    private PasswordModelInterface $passwordModelInterface;
    private AuthenticableModelInterface $authenticableModelInterface;
    private Config $config;

    public function __construct(Request $request, Filter $filter = new Filter(), Session $session = new Session(), ?Config $customConfig = null)
    {
        parent::__construct($request, $filter, $session);
        $this->config = $customConfig ?? Config::getInstance();
        $this->initSubmittable();
        $this->requestType = RequestType::from($request->server['REQUEST_METHOD']);
    }

    public function setAuthenticableModelInterface(AuthenticableModelInterface $authenticableModelInterface): void
    {
        $this->authenticableModelInterface = $authenticableModelInterface;
    }

    public function setPasswordModelInterface(PasswordModelInterface $passwordModelInterface): void
    {
        $this->passwordModelInterface = $passwordModelInterface;
    }

    public function setMultiFactorModelInterface(MultiFactorModelInterface $multiFactorModelInterface): void
    {
        $this->multiFactorModelInterface = $multiFactorModelInterface;
    }

    public function setMultiFactorRecoveryModelInterface(MultiFactorRecoveryModelInterface $multiFactorRecoveryModelInterface): void
    {
        $this->multiFactorRecoveryModelInterface = $multiFactorRecoveryModelInterface;
    }

    public function setMultiFactorWrapperInterface(MultiFactorWrapperInterface $multiFactorWrapperInterface): void
    {
        $this->multiFactorWrapperInterface = $multiFactorWrapperInterface;
    }

    public function checkAuthenticable(bool $withCsrfToken = true): bool
    {
        if ($withCsrfToken && ($this->checkCsrfToken() === false)) {
            return false;
        }
        $identifierField = $this->config->authenticationIdentifierField;
        if (array_key_exists($identifierField, $this->request->input) && $this->filter->isString($this->request->input[$identifierField])) {
            $this->authenticableInterface = $this->authenticableModelInterface->getValidAuthenticableInterfaceByIdentifier($this->request->input[$identifierField]);
            if (($this->authenticableInterface instanceof AuthenticableInterface) && $this->checkPassword($this->authenticableInterface)) {
                return true;
            } else {
                $this->formFilterError->passwordError = true;
            }
        }
        $this->formFilterError->usernameError = true;
        return false;
    }

    public function checkCsrfToken(): bool
    {
        $csrfTokenKey = $this->config->csrfTokenKey;
        if (isset($this->session->$csrfTokenKey) === false) {
            return false;
        } elseif (array_key_exists($csrfTokenKey, $this->request->input) === false) {
            return false;
        } elseif ($this->filter->isString($this->request->input[$csrfTokenKey]) === false) {
            return false;
        } else {
            return hash_equals((string) $this->session->$csrfTokenKey, $this->request->input[$csrfTokenKey]);
        }
    }

    public function checkPassword(AuthenticableInterface $authenticableInterface): bool
    {
        $passwordField = $this->config->authenticationPasswordField;
        if (array_key_exists($passwordField, $this->request->input) && $this->filter->isString($this->request->input[$passwordField])) {
            $passwordInterface = $this->passwordModelInterface->getPasswordByAuthenticableInterface($authenticableInterface);
            if ($passwordInterface instanceof PasswordInterface) {
                return Encryptor::verifyBlowfishHash($this->request->input[$passwordField], $passwordInterface->password);
            } else {
                return false;
            }
        }
        return false;
    }

    public function checkMultiFactor(AuthenticableInterface $authenticableInterface, DataMapper $dataMapper = new DataMapper()): bool
    {
        $codeField = $this->config->authenticationMultiFactorCodeField;
        if (array_key_exists($codeField, $this->request->input) && $this->filter->isString($this->request->input[$codeField])) {
            $multiFactorInterface = $this->multiFactorModelInterface->getLastActiveMultiFactorByAuthenticableInterface($authenticableInterface);
            if ($multiFactorInterface instanceof MultiFactorInterface) {
                return $this->switchMultiFactorOptions($multiFactorInterface, $this->request->input[$codeField], $dataMapper);
            }
        }
        $this->formFilterError->codeError = true;
        return false;
    }

    private function switchMultiFactorOptions(MultiFactorInterface $multiFactorInterface, #[\SensitiveParameter] string $code, DataMapper $dataMapper): bool
    {
        if ($this->multiFactorWrapperInterface->testCodeForLogin($multiFactorInterface, $code)) {
            return true;
        } elseif ($this->checkMultiFactorRecovery($multiFactorInterface, $code, $dataMapper)) {
            return true;
        } else {
            $this->formFilterError->codeError = true;
            return false;
        }
    }

    public function checkMultiFactorRecovery(MultiFactorInterface $multiFactorInterface, #[\SensitiveParameter] string $code, DataMapper $dataMapper = new DataMapper()): bool
    {
        $result = false;
        $multiFactorRecoveryInterfaceCollection = $this->multiFactorRecoveryModelInterface->getMultiFactorRecoveryInterfaceCollectionByMultiFactorInterface($multiFactorInterface);
        foreach ($multiFactorRecoveryInterfaceCollection as $multiFactorRecoveryInterface) {
            if (Encryptor::verifyBlowfishHash($code, $multiFactorRecoveryInterface->token)) {
                $dataMapper->delete($multiFactorRecoveryInterface);
                $result = true;
            }
        }
        return $result;
    }
}
