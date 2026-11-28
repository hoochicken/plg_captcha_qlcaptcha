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
 * One captcha task: the text drawn into the image and the answer the visitor has to type.
 */
final readonly class Challenge
{
    public function __construct(
        public string $text,
        public string $solution,
    ) {}

    /**
     * Answers are compared without surrounding/inner spaces and case-insensitively.
     */
    public static function normalize(string $answer): string
    {
        return strtolower((string) preg_replace('/\s+/u', '', $answer));
    }
}
