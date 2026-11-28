<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Helper;

use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Look of the captcha image, read from the plugin params.
 * The param names (typos included) are kept from version 2 so stored settings stay valid.
 */
final readonly class ImageSettings
{
    /**
     * @param array{int, int, int} $backgroundColor
     * @param array{int, int, int} $textColor
     */
    public function __construct(
        public int $width = 160,
        public int $height = 70,
        public int $fontSize = 26,
        public int $angle = 7,
        public int $startX = 20,
        public int $startY = 60,
        public array $backgroundColor = [255, 255, 255],
        public array $textColor = [0, 0, 0],
        public bool $transparent = false,
    ) {}

    public static function fromParams(Registry $params): self
    {
        return new self(
            width: self::int($params->get('captcha_intIMGWidth'), 160, 10, 1000),
            height: self::int($params->get('captcha_intIMGHeight'), 70, 10, 1000),
            fontSize: self::int($params->get('captcha_intFontSize'), 26, 4, 200),
            angle: self::int($params->get('captcha_intFontAngel'), 7, -360, 360),
            startX: self::int($params->get('captcha_intFontStartX'), 20, 0, 1000),
            startY: self::int($params->get('captcha_intFontStartY'), 60, 0, 1000),
            backgroundColor: self::color($params->get('captcha_arrBGColor'), [255, 255, 255]),
            textColor: self::color($params->get('captcha_arrTextColor'), [0, 0, 0]),
            transparent: 1 === (int) $params->get('captcha_arrBGColorTransparent', 0),
        );
    }

    private static function int(mixed $value, int $default, int $min, int $max): int
    {
        if (!is_numeric($value)) {
            return $default;
        }

        return max($min, min($max, (int) $value));
    }

    /**
     * "#abc", "#aabbcc" (with or without #) → [r, g, b]; anything else → default.
     *
     * @param array{int, int, int} $default
     * @return array{int, int, int}
     */
    public static function color(mixed $value, array $default): array
    {
        $hex = ltrim(trim((string) (\is_scalar($value) ? $value : '')), '#');
        if (preg_match('/^[0-9a-f]{3}$/i', $hex)) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            return $default;
        }

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }
}
