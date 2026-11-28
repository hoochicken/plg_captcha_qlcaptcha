<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Consistency checks between manifest, code and language files,
 * i.e. the things that break silently on install or update.
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Tests\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class PackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';
    private const LANGUAGES = ['en-GB', 'de-DE'];

    private static function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(self::ROOT . '/qlcaptcha.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $xml, 'qlcaptcha.xml is not valid XML');

        return $xml;
    }

    /** @return array<string, string> */
    private static function ini(string $tag, string $file): array
    {
        $strings = parse_ini_file(self::ROOT . "/language/$tag/$file", false, INI_SCANNER_RAW);
        self::assertIsArray($strings, "$tag/$file is not a valid ini file");

        return $strings;
    }

    public function testManifestIsAJoomla6CaptchaPlugin(): void
    {
        $xml = self::manifest();

        $this->assertSame('plugin', (string) $xml['type']);
        $this->assertSame('captcha', (string) $xml['group']);
        $this->assertSame('upgrade', (string) $xml['method']);
        $this->assertSame('Hoochicken\Plugin\Captcha\Qlcaptcha', (string) $xml->namespace);
        $this->assertSame('src', (string) $xml->namespace['path']);
        $this->assertSame('services', (string) $xml->xpath('//files/folder[@plugin="qlcaptcha"]')[0]);
        $this->assertFileExists(self::ROOT . '/services/provider.php');
        $this->assertFileExists(self::ROOT . '/src/Extension/Qlcaptcha.php');
        $this->assertFileDoesNotExist(self::ROOT . '/qlcaptcha.php', 'legacy entry file must be gone');
    }

    public function testFilesListedInManifestExist(): void
    {
        $xml = self::manifest();
        foreach ($xml->files->children() as $node) {
            $this->assertFileExists(self::ROOT . '/' . $node);
        }
        foreach ($xml->languages->language as $language) {
            $this->assertFileExists(self::ROOT . '/' . $language);
        }
    }

    public function testLegacyFilesAreGone(): void
    {
        $this->assertFileDoesNotExist(self::ROOT . '/index.html');
        $this->assertFileDoesNotExist(self::ROOT . '/fonts/index.html');
        $this->assertDirectoryDoesNotExist(self::ROOT . '/php', 'legacy classes are in src/ now');
        foreach (self::LANGUAGES as $tag) {
            // Joomla 6 only loads language files without the tag prefix
            $this->assertSame([], glob(self::ROOT . "/language/$tag/$tag.*.ini"));
        }
    }

    public function testVersionsMatchUpdateServer(): void
    {
        $update = simplexml_load_file(self::ROOT . '/_jupdate/plg_captcha_qlcaptcha.xml');
        $version = (string) self::manifest()->version;

        $this->assertSame($version, (string) $update->update->version);
        $this->assertStringContainsString("v$version.zip", (string) $update->update->downloads->downloadurl);
        $this->assertSame('qlcaptcha', (string) $update->update->element);
        $this->assertSame('captcha', (string) $update->update->folder);
        $this->assertMatchesRegularExpression('/^' . $update->update->targetplatform['version'] . '$/', '6.2.0');
    }

    /** @return iterable<string, array{string}> */
    public static function languages(): iterable
    {
        foreach (self::LANGUAGES as $tag) {
            yield $tag => [$tag];
        }
    }

    #[DataProvider('languages')]
    public function testAllManifestLanguageKeysAreTranslated(string $tag): void
    {
        $xml = file_get_contents(self::ROOT . '/qlcaptcha.xml');
        preg_match_all('/\bPLG_CAPTCHA_QLCAPTCHA[A-Z0-9_]*/', $xml, $matches);
        $strings = self::ini($tag, 'plg_captcha_qlcaptcha.ini') + self::ini($tag, 'plg_captcha_qlcaptcha.sys.ini');

        $missing = array_diff(array_unique($matches[0]), array_keys($strings));
        $this->assertSame([], array_values($missing), "keys used in the manifest but not translated in $tag");
    }

    #[DataProvider('languages')]
    public function testAllCodeLanguageKeysAreTranslated(string $tag): void
    {
        $code = '';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/src', \FilesystemIterator::SKIP_DOTS)) as $file) {
            $code .= file_get_contents($file->getPathname());
        }
        preg_match_all('/\'(PLG_CAPTCHA_QLCAPTCHA[A-Z0-9_]*)\'/', $code, $matches);
        $this->assertNotEmpty($matches[1]);

        $missing = array_diff(array_unique($matches[1]), array_keys(self::ini($tag, 'plg_captcha_qlcaptcha.ini')));
        $this->assertSame([], array_values($missing), "keys used in src/ but not translated in $tag");
    }

    #[DataProvider('languages')]
    public function testSysIniHasNameAndDescription(string $tag): void
    {
        $sys = self::ini($tag, 'plg_captcha_qlcaptcha.sys.ini');

        $this->assertArrayHasKey('PLG_CAPTCHA_QLCAPTCHA', $sys);
        $this->assertArrayHasKey('PLG_CAPTCHA_QLCAPTCHA_DESC', $sys);
    }

    #[DataProvider('languages')]
    public function testLanguageFilesHaveSameKeys(string $tag): void
    {
        $this->assertSame(
            array_keys(self::ini('en-GB', 'plg_captcha_qlcaptcha.ini')),
            array_keys(self::ini($tag, 'plg_captcha_qlcaptcha.ini'))
        );
    }

    /** @return iterable<string, array{string}> */
    public static function phpFiles(): iterable
    {
        $root = realpath(self::ROOT);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $relative = substr(str_replace('\\', '/', $file->getPathname()), \strlen($root) + 1);
            if ($file->getExtension() !== 'php' || preg_match('#^(vendor|\.git|tests)/#', $relative)) {
                continue;
            }
            yield $relative => [$file->getPathname()];
        }
    }

    #[DataProvider('phpFiles')]
    public function testPhpFileLints(string $path): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));
    }
}
