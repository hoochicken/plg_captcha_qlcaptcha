<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Tests\Unit\Helper;

use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ImageRenderer;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ImageSettings;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

#[CoversClass(ImageRenderer::class)]
#[CoversClass(ImageSettings::class)]
final class ImageTest extends TestCase
{
    private const FONT = __DIR__ . '/../../../fonts/LS-Bold.otf';

    public function testSettingsFromStoredParamsOfVersion2(): void
    {
        $settings = ImageSettings::fromParams(new Registry([
            'captcha_intIMGWidth' => '200', 'captcha_intIMGHeight' => '80', 'captcha_intFontSize' => '30',
            'captcha_intFontAngel' => '12', 'captcha_intFontStartX' => '15', 'captcha_intFontStartY' => '55',
            'captcha_arrBGColor' => '#ff8000', 'captcha_arrTextColor' => '#0f0', 'captcha_arrBGColorTransparent' => '1',
        ]));

        $this->assertEquals(new ImageSettings(200, 80, 30, 12, 15, 55, [255, 128, 0], [0, 255, 0], true), $settings);
    }

    public function testSettingsDefaultsAndLimits(): void
    {
        $this->assertEquals(new ImageSettings(), ImageSettings::fromParams(new Registry()));

        $settings = ImageSettings::fromParams(new Registry([
            'captcha_intIMGWidth' => '99999', 'captcha_intIMGHeight' => 'abc', 'captcha_arrBGColor' => 'red',
        ]));
        $this->assertSame(1000, $settings->width);
        $this->assertSame(70, $settings->height);
        $this->assertSame([255, 255, 255], $settings->backgroundColor);
    }

    public function testColor(): void
    {
        $this->assertSame([0, 79, 0], ImageSettings::color('#004f00', [1, 1, 1]));
        $this->assertSame([170, 187, 204], ImageSettings::color('ABC', [1, 1, 1]));
        $this->assertSame([1, 1, 1], ImageSettings::color('#12345', [1, 1, 1]));
        $this->assertSame([1, 1, 1], ImageSettings::color(['x'], [1, 1, 1]));
    }

    #[RequiresPhpExtension('gd')]
    public function testRendersGifOfConfiguredSize(): void
    {
        $renderer = new ImageRenderer(self::FONT, new ImageSettings(width: 123, height: 45, transparent: true));

        $gif = $renderer->gif('bc3d');
        $this->assertStringStartsWith('GIF8', $gif);
        $this->assertSame([123, 45], \array_slice(getimagesizefromstring($gif) ?: [], 0, 2));

        $uri = $renderer->dataUri('bc3d');
        $this->assertStringStartsWith('data:image/gif;base64,', $uri);
        $this->assertStringStartsWith('GIF8', base64_decode(substr($uri, 22), true));
    }

    public function testMissingFontIsReported(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('font file "nope.otf" not found');

        (new ImageRenderer('/somewhere/nope.otf', new ImageSettings()))->gif('x');
    }
}
