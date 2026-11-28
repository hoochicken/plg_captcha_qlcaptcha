<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Tests\Unit\Helper;

use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\Challenge;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ChallengeGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

#[CoversClass(ChallengeGenerator::class)]
#[CoversClass(Challenge::class)]
final class ChallengeGeneratorTest extends TestCase
{
    /** @return iterable<string, array{int, int}> */
    public static function lengths(): iterable
    {
        yield 'default' => [4, 4];
        yield 'one' => [1, 1];
        yield 'too short' => [0, 1];
        yield 'negative' => [-3, 1];
        yield 'too long' => [50, 12];
    }

    #[DataProvider('lengths')]
    public function testSimplexHasLengthAndAllowedCharsOnly(int $length, int $expected): void
    {
        $challenge = (new ChallengeGenerator())->simplex($length);

        $this->assertSame($expected, \strlen($challenge->text));
        $this->assertSame($challenge->text, $challenge->solution);
        $this->assertMatchesRegularExpression('/^[' . ChallengeGenerator::CHARS . ']+$/', $challenge->text);
    }

    public function testSimplexIsRandom(): void
    {
        $generator = new ChallengeGenerator();
        $texts = array_map(static fn(): string => $generator->simplex(8)->text, range(1, 20));

        $this->assertGreaterThan(15, \count(array_unique($texts)));
    }

    public function testCalculatorSolutionsAreCorrect(): void
    {
        $generator = new ChallengeGenerator(new Randomizer(new Mt19937(42)));
        $seen = [];

        for ($i = 0; $i < 500; $i++) {
            $challenge = $generator->calculator();
            $this->assertMatchesRegularExpression('/^\d+ [-+x:] \d+$/', $challenge->text);
            [$a, $op, $b] = explode(' ', $challenge->text);
            $expected = match ($op) {
                '+' => $a + $b,
                '-' => $a - $b,
                'x' => $a * $b,
                ':' => $a / $b,
            };
            $this->assertSame((string) $expected, $challenge->solution, $challenge->text);
            $this->assertGreaterThan(0, (int) $challenge->solution, 'no zero or negative results');
            $seen[$op] = true;
        }

        $this->assertEqualsCanonicalizing(['+', '-', 'x', ':'], array_keys($seen), 'all four kinds occur');
    }

    public function testCreatePicksType(): void
    {
        $generator = new ChallengeGenerator();

        $this->assertSame(6, \strlen($generator->create(ChallengeGenerator::TYPE_SIMPLEX, 6)->text));
        $this->assertMatchesRegularExpression('/^\d+ [-+x:] \d+$/', $generator->create(ChallengeGenerator::TYPE_CALCULATOR, 6)->text);
        $this->assertSame(6, \strlen($generator->create(99, 6)->text), 'unknown type falls back to simplex');
    }

    public function testNormalize(): void
    {
        $this->assertSame('ab3d', Challenge::normalize("  aB 3\tD \n"));
        $this->assertSame('12', Challenge::normalize(' 12 '));
        $this->assertSame('', Challenge::normalize('   '));
    }
}
