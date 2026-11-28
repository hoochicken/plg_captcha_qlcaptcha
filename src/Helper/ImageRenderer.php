<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Draws the captcha text with GD and returns the image as data URI,
 * so no image file is written to the server (and nothing has to be cleaned up).
 */
final readonly class ImageRenderer
{
    public function __construct(
        private string $fontPath,
        private ImageSettings $settings,
    ) {}

    /**
     * @throws \RuntimeException when gd/freetype or the font is missing
     */
    public function assertUsable(): void
    {
        if (!\function_exists('imagecreate') || !\function_exists('imagettftext')) {
            throw new \RuntimeException('qlcaptcha requires the PHP extension gd with FreeType support on the server.');
        }
        if (!is_file($this->fontPath)) {
            throw new \RuntimeException(\sprintf('qlcaptcha: font file "%s" not found.', basename($this->fontPath)));
        }
    }

    public function dataUri(string $text): string
    {
        return 'data:image/gif;base64,' . base64_encode($this->gif($text));
    }

    public function gif(string $text): string
    {
        $this->assertUsable();

        $s = $this->settings;
        $image = imagecreate($s->width, $s->height);
        if (false === $image) {
            throw new \RuntimeException('qlcaptcha: image could not be created.');
        }

        $background = (int) imagecolorallocate($image, ...$s->backgroundColor);
        $color = (int) imagecolorallocate($image, ...$s->textColor);
        imagettftext($image, $s->fontSize, $s->angle, $s->startX, $s->startY, $color, $this->fontPath, $text);
        if ($s->transparent) {
            imagecolortransparent($image, $background);
        }

        ob_start();
        imagegif($image);

        return (string) ob_get_clean();
    }
}
