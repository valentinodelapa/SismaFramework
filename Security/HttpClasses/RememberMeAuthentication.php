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
 * Accesso persistente ("ricordami") con token selettore:validatore.
 *
 * Il cookie contiene il selettore (con cui si cerca il token) e il validatore
 * in chiaro; nel database si salva solo l'hash del validatore, confrontato in
 * tempo costante. Ogni uso riuscito sostituisce il token con uno nuovo, con
 * selettore e validatore nuovi ma la stessa scadenza: un cookie copiato vale
 * al più fino al successivo uso da parte dell'utente, poi il suo selettore non
 * esiste più, e in ogni caso non oltre REMEMBER_ME_LIFETIME dall'accesso con
 * la password, perché la rotazione non sposta la scadenza.
 * Un validatore sbagliato per un selettore esistente indica che qualcuno
 * conosce il selettore (per esempio dal database) e prova a indovinare il
 * validatore: vengono revocati tutti i token dell'entità autenticabile.
 * Un selettore sconosciuto (token già sostituito, anche da una richiesta
 * parallela, scaduto o revocato) non cancella il cookie, perché la risposta
 * che lo cancella potrebbe arrivare dopo quella che ha inviato il token nuovo.
 *
 * Come Authentication, la classe valida soltanto: la sessione la imposta
 * l'applicazione dopo checkRememberMe().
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

    /**
     * Indica se il form di accesso ha chiesto di ricordare l'utente
     * (campo AUTHENTICATION_REMEMBER_ME_FIELD con un valore non vuoto).
     */
    public function isRememberMeRequested(): bool
    {
        $value = $this->request->input[$this->config->authenticationRememberMeField] ?? null;
        return $this->filter->isString($value) && ($value !== '0');
    }

    /**
     * Crea un token per l'entità autenticabile, valido REMEMBER_ME_LIFETIME
     * secondi da adesso, e invia il cookie. Il token del cookie presentato,
     * se valido, viene revocato: il cookie nuovo lo sostituisce sul dispositivo.
     */
    public function remember(AuthenticableInterface $authenticableInterface, DataMapper $dataMapper = new DataMapper()): void
    {
        $presentedRememberMeInterface = $this->getPresentedRememberMeInterface();
        if ($presentedRememberMeInterface instanceof RememberMeInterface) {
            $dataMapper->delete($presentedRememberMeInterface);
        }
        $this->issue($authenticableInterface, time() + $this->config->rememberMeLifetime, $dataMapper);
    }

    /**
     * Verifica il cookie: se il token è valido lo sostituisce con uno nuovo,
     * con la stessa scadenza, e rende disponibile l'entità autenticabile con
     * getAuthenticableInterface(). Un cookie malformato, scaduto o con
     * validatore sbagliato viene cancellato.
     */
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

    /**
     * Revoca il token del cookie presentato e cancella il cookie (da chiamare
     * al logout).
     */
    public function forget(DataMapper $dataMapper = new DataMapper()): void
    {
        $presentedRememberMeInterface = $this->getPresentedRememberMeInterface();
        if ($presentedRememberMeInterface instanceof RememberMeInterface) {
            $dataMapper->delete($presentedRememberMeInterface);
        }
        $this->forgetCookie();
    }

    /**
     * Revoca tutti i token dell'entità autenticabile (cambio della password,
     * disattivazione). Non cancella il cookie della richiesta, che può
     * appartenere a un'altra entità (un amministratore che cambia la password
     * di un utente): un cookie revocato resta senza effetto.
     */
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

    /**
     * Token del cookie presentato, solo se il validatore è corretto: chi
     * conosce soltanto il selettore non può farlo revocare.
     */
    private function getPresentedRememberMeInterface(): ?RememberMeInterface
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

    private function isValidatorCorrect(RememberMeInterface $rememberMeInterface, string $validator): bool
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

    private function isHexadecimalOfBytes(string $value, int $bytes): bool
    {
        return (strlen($value) === ($bytes * 2)) && ctype_xdigit($value);
    }

    private function forgetCookie(): void
    {
        if (array_key_exists($this->config->rememberMeCookieName, $this->request->cookie)) {
            $this->cookie->delete($this->config->rememberMeCookieName, $this->isSecure());
        }
    }

    private function getTokenHash(string $validator): string
    {
        return hash($this->config->rememberMeHashAlgorithm, $validator);
    }

    private function isSecure(): bool
    {
        return Communication::getCommunicationProtocol($this->request, $this->config) === CommunicationProtocol::https;
    }
}
