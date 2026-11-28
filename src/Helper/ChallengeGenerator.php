<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Helper;

use Random\Randomizer;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Creates the captcha tasks: random characters ("simplex") or a small calculation ("calculator").
 */
final readonly class ChallengeGenerator
{
    public const int TYPE_SIMPLEX = 1;
    public const int TYPE_CALCULATOR = 2;

    /** characters that are easy to tell apart in the image (no i, j, l, a, 0, 1, 9) */
    public const string CHARS = 'bcdefghkmnopqrstuvwxyz2345678';

    public const int MIN_LENGTH = 1;
    public const int MAX_LENGTH = 12;

    private Randomizer $randomizer;

    public function __construct(?Randomizer $randomizer = null)
    {
        // default engine: CSPRNG
        $this->randomizer = $randomizer ?? new Randomizer();
    }

    public function create(int $type, int $length): Challenge
    {
        return self::TYPE_CALCULATOR === $type ? $this->calculator() : $this->simplex($length);
    }

    public function simplex(int $length): Challenge
    {
        $length = max(self::MIN_LENGTH, min(self::MAX_LENGTH, $length));
        $text = $this->randomizer->getBytesFromString(self::CHARS, $length);

        return new Challenge($text, $text);
    }

    /**
     * Small calculation: division only when it is exact, multiplication only up to 10 x 10,
     * subtraction only with a positive result, otherwise addition.
     */
    public function calculator(): Challenge
    {
        $first = $this->randomizer->getInt(5, 20);
        $second = $this->randomizer->getInt(5, 10);
        $subtractOrDivide = 0 === $this->randomizer->getInt(0, 1);

        [$text, $solution] = match (true) {
            $subtractOrDivide && $first > $second && 0 === $first % $second => ["$first : $second", intdiv($first, $second)],
            $subtractOrDivide && $first > $second => ["$first - $second", $first - $second],
            !$subtractOrDivide && $first <= 10 => ["$first x $second", $first * $second],
            default => ["$first + $second", $first + $second],
        };

        return new Challenge($text, (string) $solution);
    }
}
