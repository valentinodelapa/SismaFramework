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

namespace SismaFramework\Console\Services\Upgrade\Utils;

use SismaFramework\Console\Exceptions\VersionMismatchException;

/**
 * Utility class for detecting and managing module versions
 *
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class VersionDetector
{

    private const string FRAMEWORK_VERSION_PATTERN = '/("framework_version"\s*:\s*")[^"]*(")/';
    private const string FRAMEWORK_REQUIREMENT_PATTERN = '/("requires"\s*:\s*\{[^}]*?"sismaframework"\s*:\s*")[^"]*(")/';
    private const string FIRST_MEMBER_PATTERN = '/^(\s*\{)(\s*)(?=")/';
    private const string EMPTY_OBJECT_PATTERN = '/\{\s*\}/';

    public function hasVersionFile(string $modulePath): bool
    {
        return file_exists($this->getVersionFilePath($modulePath));
    }

    public function detectVersion(string $modulePath): string
    {
        $data = $this->readVersionFile($modulePath);
        return $data['framework_version'] ?? $data['version'] ?? throw new VersionMismatchException(
            "No 'framework_version' or 'version' field found in module.json"
        );
    }

    public function checkVersionFile(string $modulePath): void
    {
        $this->readVersionFile($modulePath);
    }

    public function updateVersion(string $modulePath, string $newVersion): void
    {
        $data = $this->readVersionFile($modulePath);
        $content = file_get_contents($this->getVersionFilePath($modulePath));
        $content = array_key_exists('framework_version', $data) ? $this->replaceFrameworkVersion($content, $newVersion) : $this->insertFrameworkVersion($content, $newVersion);
        file_put_contents($this->getVersionFilePath($modulePath), $this->replaceFrameworkRequirement($content, $newVersion));
    }

    private function replaceFrameworkVersion(string $content, string $newVersion): string
    {
        return preg_replace(self::FRAMEWORK_VERSION_PATTERN, '${1}' . $newVersion . '${2}', $content, 1);
    }

    private function insertFrameworkVersion(string $content, string $newVersion): string
    {
        $frameworkVersionMember = '"framework_version": "' . $newVersion . '"';
        if (preg_match(self::FIRST_MEMBER_PATTERN, $content) === 1) {
            return preg_replace(self::FIRST_MEMBER_PATTERN, '${1}${2}' . $frameworkVersionMember . ',${2}', $content, 1);
        }
        return preg_replace(self::EMPTY_OBJECT_PATTERN, '{' . $frameworkVersionMember . '}', $content, 1);
    }

    private function replaceFrameworkRequirement(string $content, string $newVersion): string
    {
        return preg_replace(self::FRAMEWORK_REQUIREMENT_PATTERN, '${1}>=' . $newVersion . '${2}', $content, 1);
    }

    private function readVersionFile(string $modulePath): array
    {
        if (!$this->hasVersionFile($modulePath)) {
            throw new VersionMismatchException(
                "module.json not found in {$modulePath}. Please create it with version information or pass the current version with --from."
            );
        }
        $data = json_decode(file_get_contents($this->getVersionFilePath($modulePath)), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new VersionMismatchException(
                "Invalid JSON in module.json: " . json_last_error_msg()
            );
        }
        return $data;
    }

    private function getVersionFilePath(string $modulePath): string
    {
        return $modulePath . DIRECTORY_SEPARATOR . 'module.json';
    }

    /**
     * Validate if a version string is valid (semantic versioning)
     *
     * @param string $version Version string to validate
     * @return bool True if valid
     */
    public function isValidVersion(string $version): bool
    {
        return (bool) preg_match('/^\d+\.\d+\.\d+$/', $version);
    }

    /**
     * Compare two versions
     *
     * @param string $version1 First version
     * @param string $version2 Second version
     * @return int -1 if version1 < version2, 0 if equal, 1 if version1 > version2
     */
    public function compareVersions(string $version1, string $version2): int
    {
        return version_compare($version1, $version2);
    }
}
