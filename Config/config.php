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

namespace SismaFramework\Config;

/* Name Constant */

const APPLICATION = "Sample";
const ASSETS = "Assets";
const CACHE = "Cache";
const CONTROLLERS = "Controllers";
const DEFAULT_PATH = "home";
const DEFAULT_ACTION = "index";
const ENTITIES = "Entities";
const FIXTURES = "Fixtures";
const FORMS = "Forms";
const LOGS = "Logs";
const LOCALES = "Locales";
const MODELS = "Models";
const PROJECT = "SismaFramework";
const SYSTEM = "SismaFramework";
const STRUCTURAL = "Structural";
const TEMPLATES = "Templates";
const RESOURCES = "Resources";
const VIEWS = "Views";
const DIRECTORY_UP = "..";

/* Base Constant */
const LANGUAGE = "it_IT";
const MAX_RELOAD_ATTEMPTS = 3;
const ROOT_PATH = __DIR__ . DIRECTORY_SEPARATOR . DIRECTORY_UP . DIRECTORY_SEPARATOR . DIRECTORY_UP . DIRECTORY_SEPARATOR;
const APPLICATION_PATH = APPLICATION . DIRECTORY_SEPARATOR;
const APPLICATION_NAMESPACE = APPLICATION . "\\";
const APPLICATION_ASSETS_PATH = APPLICATION_PATH . ASSETS . DIRECTORY_SEPARATOR;
const SYSTEM_PATH = ROOT_PATH . SYSTEM . DIRECTORY_SEPARATOR;
const STRUCTURAL_PATH = SYSTEM_PATH . STRUCTURAL;
const STRUCTURAL_ASSETS_PATH = STRUCTURAL_PATH . DIRECTORY_SEPARATOR . ASSETS . DIRECTORY_SEPARATOR;
define(__NAMESPACE__ . '\DEVELOPMENT_ENVIRONMENT', filter_var(getenv('DEVELOPMENT_ENVIRONMENT'), FILTER_VALIDATE_BOOLEAN));
define(__NAMESPACE__ . '\HTTPS_IS_FORCED', filter_var(getenv('HTTPS_IS_FORCED'), FILTER_VALIDATE_BOOLEAN));
const MODULE_FOLDERS = ["SismaFramework"];
const AUTOLOAD_NAMESPACE_MAPPER = [];
const AUTOLOAD_CLASS_MAPPER = [];

/* Fixtures Constant */
const FIXTURE_PATH = APPLICATION_PATH . FIXTURES . DIRECTORY_SEPARATOR;
const FIXTURE_NAMESPACE = APPLICATION_NAMESPACE . FIXTURES . "\\";

/* Object Relational Mapper Constant */
const ORM_CACHE = true;
const REFERENCE_CACHE_DIRECTORY = SYSTEM_PATH . APPLICATION_PATH . CACHE . DIRECTORY_SEPARATOR;
const ENTITY_REFERENCE_CACHE_PATH = REFERENCE_CACHE_DIRECTORY . "entityReferenceCache.json";

/* Orm Schema Constant */
const ORM_SCHEMA_DEFAULT_STRING_LENGTH = 255;
const ORM_SCHEMA_CHARACTER_SET = "utf8mb4";
const ORM_SCHEMA_COLLATION = "utf8mb4_unicode_ci";

/* Orm Adapter Constant */
const DEFAULT_ORM_ADAPTER_TYPE = "mysql";

/* Entities Constant */
const ENTITY_PATH = APPLICATION_PATH . ENTITIES . DIRECTORY_SEPARATOR;
const ENTITY_NAMESPACE = APPLICATION_NAMESPACE . ENTITIES . "\\";
const DEFAULT_PRIMARY_KEY_PROPERTY_NAME = "id";
const FOREIGN_KEY_SUFFIX = "Collection";
const PARENT_PREFIX_PROPERTY_NAME = "parent";
const SON_COLLECTION_PROPERTY_NAME = "sonCollection";

/* Models Constant */
const MODEL_NAMESPACE = APPLICATION_NAMESPACE . MODELS . "\\";
const SON_COLLECTION_GETTER_METHOD = "getSonCollection";

/* Forms Constant */
const PRIMARY_KEY_PASS_ACCEPTED = false;

/* Dispatcher Constant */
const CONTROLLER_NAMESPACE = APPLICATION_NAMESPACE . CONTROLLERS . "\\";
const CUSTOM_RENDERABLE_RESOURCE_TYPES = [];
const CUSTOM_DOWNLOADABLE_RESOURCE_TYPES = [];
const PRESERVED_QUERY_STRING_PARAMETERS = ["utm_source", "utm_medium", "utm_campaign", "utm_term", "utm_content", "utm_id", "gclid", "gbraid", "wbraid", "dclid", "fbclid", "msclkid", "mc_cid", "mc_eid", "_ga", "_gl"];
const RESOURCE_CACHE_MAX_AGE = 86400;

/* Render Constant */
const LOCALES_PATH = APPLICATION_PATH . LOCALES . DIRECTORY_SEPARATOR;
const VIEWS_PATH = APPLICATION_PATH . VIEWS . DIRECTORY_SEPARATOR;
const STRUCTURAL_VIEWS_PATH = STRUCTURAL_PATH . DIRECTORY_SEPARATOR . VIEWS . DIRECTORY_SEPARATOR;

/* Templater Constant */
const TEMPLATES_PATH = APPLICATION_PATH . TEMPLATES . DIRECTORY_SEPARATOR;
const STRUCTURAL_TEMPLATES_PATH = STRUCTURAL_PATH . DIRECTORY_SEPARATOR . TEMPLATES . DIRECTORY_SEPARATOR;

/* Resource Constant */
const RESOURCES_PATH = APPLICATION_PATH . RESOURCES . DIRECTORY_SEPARATOR;

/* Log Constants */
const LOG_DIRECTORY_PATH = SYSTEM_PATH . APPLICATION_PATH . LOGS . DIRECTORY_SEPARATOR;
const LOG_PATH = LOG_DIRECTORY_PATH . "log.txt";
const LOG_VERBOSE_ACTIVE = true;
const LOG_DEVELOPMENT_MAX_ROW = 1000;
const LOG_PRODUCTION_MAX_ROW = 100;

/* Encryptor Constants */
const SIMPLE_RANDOM_TOKEN_BYTES = 16;
const SIMPLE_HASH_ALGORITHM = "sha256";
const BLOWFISH_HASH_WORKLOAD = 12;
define(__NAMESPACE__ . '\ENCRYPTION_PASSPHRASE', getenv('ENCRYPTION_PASSPHRASE') ?: "");
const ENCRYPTION_ALGORITHM = "AES-256-CBC";
const INITIALIZATION_VECTOR_BYTES = 16;
const ENCRYPTED_PROPERTY_INITIALIZATION_VECTOR_SUFFIX = "InitializationVector";
const ASYMMETRIC_KEY_TYPE = OPENSSL_KEYTYPE_RSA;
const ASYMMETRIC_KEY_BITS = 2048;
const ASYMMETRIC_DIGEST_ALGORITHM = "sha256";
const CERTIFICATE_VALIDITY_DAYS = 3650;
define(__NAMESPACE__ . '\OPENSSL_CONFIG_PATH', getenv('OPENSSL_CONFIG_PATH') ?: "");
const PASSWORD_KEY_DERIVATION_DEFAULT_ITERATIONS = 600000;
const PASSWORD_KEY_DERIVATION_MINIMUM_ITERATIONS = 100000;
const PASSWORD_KEY_DERIVATION_MAXIMUM_ITERATIONS = 10000000;
const PASSWORD_KEY_DERIVATION_HASH_ALGORITHM = "sha256";
const PASSWORD_KEY_DERIVATION_SALT_BYTES = 16;
const PASSWORD_ENCRYPTION_ALGORITHM = "aes-256-gcm";
const PASSWORD_ENCRYPTION_INITIALIZATION_VECTOR_BYTES = 12;
const PASSWORD_ENCRYPTION_TAG_BYTES = 16;
const PASSWORD_ENCRYPTION_MINIMUM_TAG_BYTES = 12;
const PASSWORD_ENVELOPE_VERSION = "sisma-pw2";
const PASSWORD_ENVELOPE_SEPARATOR = "$";
const PASSWORD_ENVELOPE_KEY_DERIVATION_PREFIX = "pbkdf2-";

/* Session Constants */
const SESSION_LIFETIME = 3600;
const SESSION_COOKIE_PATH = "/";
const SESSION_COOKIE_DOMAIN = "";
const SESSION_COOKIE_HTTP_ONLY = true;
const SESSION_COOKIE_SAME_SITE = "Lax";
const SESSION_TOKEN_KEY = "token";
const SESSION_TOKEN_HASH_ALGORITHM = "sha512";
const SESSION_TOKEN_INCLUDES_REMOTE_ADDRESS = true;
const SESSION_ROTATION_GRACE_SECONDS = 30;
const SESSION_MAXIMUM_ROTATION_HOPS = 10;
const SESSION_ROTATED_AT_KEY = "__sismaSessionRotatedAt";
const SESSION_NEXT_SESSION_ID_KEY = "__sismaNextSessionId";
const SESSION_LOCK_KEY = "__sismaSessionLockedAt";
const SESSION_LOCK_LAST_ACTIVITY_KEY = "__sismaSessionLastActivity";
const SESSION_LOCK_FAILED_ATTEMPTS_KEY = "__sismaSessionUnlockFailedAttempts";
const SESSION_LOCK_MAXIMUM_ATTEMPTS = 5;

/* Authentication Constants */
const CSRF_TOKEN_KEY = "csrfToken";
const AUTHENTICATION_IDENTIFIER_FIELD = "identifier";
const AUTHENTICATION_PASSWORD_FIELD = "password";
const AUTHENTICATION_MULTI_FACTOR_CODE_FIELD = "code";
const AUTHENTICATION_REMEMBER_ME_FIELD = "rememberMe";
const OAUTH_STATE_KEY = "oauthState";
const OAUTH_STATE_BYTES = 16;

/* Remember Me Constants */
const REMEMBER_ME_COOKIE_NAME = "sismaRememberMe";
const REMEMBER_ME_LIFETIME = 2592000;
const REMEMBER_ME_SELECTOR_BYTES = 12;
const REMEMBER_ME_VALIDATOR_BYTES = 32;
const REMEMBER_ME_HASH_ALGORITHM = "sha256";

/* Database Constant */
define(__NAMESPACE__ . '\ORM_DATABASE_HOST', getenv('ORM_DATABASE_HOST') ?: "");
define(__NAMESPACE__ . '\ORM_DATABASE_NAME', getenv('ORM_DATABASE_NAME') ?: "");
define(__NAMESPACE__ . '\ORM_DATABASE_PASSWORD', getenv('ORM_DATABASE_PASSWORD') ?: "");
define(__NAMESPACE__ . '\ORM_DATABASE_PORT', getenv('ORM_DATABASE_PORT') ?: "");
define(__NAMESPACE__ . '\ORM_DATABASE_USERNAME', getenv('ORM_DATABASE_USERNAME') ?: "");

/* Object Document Mapper Constant */
const ODM_CACHE = true;
const DOCUMENT_REFERENCE_CACHE_PATH = REFERENCE_CACHE_DIRECTORY . "documentReferenceCache.json";
const REFERENCE_CHECK_CHUNK_SIZE = 1000;
const DEFAULT_ODM_ADAPTER_TYPE = "mongodb";
define(__NAMESPACE__ . '\ODM_DATABASE_HOST', getenv('ODM_DATABASE_HOST') ?: "");
define(__NAMESPACE__ . '\ODM_DATABASE_NAME', getenv('ODM_DATABASE_NAME') ?: "");
define(__NAMESPACE__ . '\ODM_DATABASE_PASSWORD', getenv('ODM_DATABASE_PASSWORD') ?: "");
define(__NAMESPACE__ . '\ODM_DATABASE_PORT', getenv('ODM_DATABASE_PORT') ?: "");
define(__NAMESPACE__ . '\ODM_DATABASE_USERNAME', getenv('ODM_DATABASE_USERNAME') ?: "");
define(__NAMESPACE__ . '\ODM_DATABASE_URI', getenv('ODM_DATABASE_URI') ?: "");

/* Documents Constant */
const DOCUMENT_PATH = APPLICATION_PATH . "Documents" . DIRECTORY_SEPARATOR;
const DOCUMENT_NAMESPACE = APPLICATION_NAMESPACE . "Documents\\";

/* Document Models Constant */
const DOCUMENT_MODEL_NAMESPACE = APPLICATION_NAMESPACE . "DocumentModels\\";

/* Document Forms Constant */
const DOCUMENT_FORMS = "DocumentForms";
