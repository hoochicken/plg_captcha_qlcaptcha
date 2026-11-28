<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Tests\Unit\Helper;

use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\Challenge;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Helper\ChallengeStore;
use Hoochicken\Plugin\Captcha\Qlcaptcha\Tests\Unit\MemorySession;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ChallengeStore::class)]
#[UsesClass(Challenge::class)]
final class ChallengeStoreTest extends TestCase
{
    private MemorySession $session;
    private int $now = 1_000_000;

    protected function setUp(): void
    {
        $this->session = new MemorySession();
    }

    private function store(): ChallengeStore
    {
        return new ChallengeStore($this->session, fn(): int => $this->now);
    }

    public function testRightAnswerIsAcceptedCaseAndSpaceInsensitive(): void
    {
        $key = $this->store()->add(new Challenge('bc3d', 'bc3d'));

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $key);
        $this->assertTrue($this->store()->verify($key, ' BC 3d '));
    }

    public function testKeyCanBeUsedOnlyOnce(): void
    {
        $key = $this->store()->add(new Challenge('bc3d', 'bc3d'));

        $this->assertTrue($this->store()->verify($key, 'bc3d'));
        $this->assertFalse($this->store()->verify($key, 'bc3d'), 'replay must fail');
    }

    public function testWrongAnswerUsesUpTheKey(): void
    {
        $key = $this->store()->add(new Challenge('bc3d', 'bc3d'));

        $this->assertFalse($this->store()->verify($key, 'xxxx'));
        $this->assertFalse($this->store()->verify($key, 'bc3d'), 'no second guess on the same image');
    }

    public function testEmptyAnswerUnknownKeyAndOtherKeyFail(): void
    {
        $key1 = $this->store()->add(new Challenge('aaaa', 'aaaa'));
        $key2 = $this->store()->add(new Challenge('bbbb', 'bbbb'));

        $this->assertFalse($this->store()->verify('', ''));
        $this->assertFalse($this->store()->verify('unknown', 'aaaa'));
        $this->assertFalse($this->store()->verify($key2, 'aaaa'), 'answer of another captcha');
        $this->assertFalse($this->store()->verify($key1, ''));
    }

    public function testSeveralCaptchasAtOnce(): void
    {
        $key1 = $this->store()->add(new Challenge('aaaa', 'aaaa'));
        $key2 = $this->store()->add(new Challenge('3 + 4', '7'));

        $this->assertTrue($this->store()->verify($key2, '7'));
        $this->assertTrue($this->store()->verify($key1, 'aaaa'));
    }

    public function testExpiredEntriesFail(): void
    {
        $key = $this->store()->add(new Challenge('aaaa', 'aaaa'));
        $this->now += ChallengeStore::LIFETIME + 1;

        $this->assertFalse($this->store()->verify($key, 'aaaa'));
    }

    public function testOnlyNewestEntriesAreKept(): void
    {
        $first = $this->store()->add(new Challenge('aaaa', 'aaaa'));
        for ($i = 0; $i < ChallengeStore::MAX_ENTRIES; $i++) {
            $last = $this->store()->add(new Challenge('bbbb', 'bbbb'));
        }

        $this->assertCount(ChallengeStore::MAX_ENTRIES, $this->session->get(ChallengeStore::SESSION_KEY));
        $this->assertFalse($this->store()->verify($first, 'aaaa'));
        $this->assertTrue($this->store()->verify($last, 'bbbb'));
    }

    public function testBrokenSessionDataIsIgnored(): void
    {
        $this->session->set(ChallengeStore::SESSION_KEY, 'garbage');
        $key = $this->store()->add(new Challenge('aaaa', 'aaaa'));
        $this->assertTrue($this->store()->verify($key, 'aaaa'));

        // structure of version 2 (filename/text/code arrays) must not validate anything
        $this->session->set(ChallengeStore::SESSION_KEY, ['code' => [5 => 'aaaa'], 'text' => [5 => 'aaaa']]);
        $this->assertFalse($this->store()->verify('5', 'aaaa'));
        $this->assertFalse($this->store()->verify('code', 'aaaa'));
    }
}
