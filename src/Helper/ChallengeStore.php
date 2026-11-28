<?php

/**
 * @package        plg_captcha_qlcaptcha
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Captcha\Qlcaptcha\Helper;

use Joomla\Session\SessionInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Keeps the open captcha solutions in the session, one per key, so several forms on one page
 * (or in several tabs) each have their own captcha.
 *
 * Every key can be checked exactly once: a solved captcha can't be replayed and a wrong guess
 * can't be retried against the same image.
 */
final readonly class ChallengeStore
{
    public const string SESSION_KEY = 'plg_captcha_qlcaptcha';
    public const int MAX_ENTRIES = 20;
    public const int LIFETIME = 3600;

    public function __construct(
        private SessionInterface $session,
        private ?\Closure $clock = null,
    ) {}

    /**
     * Stores the solution and returns the key to put into the form.
     */
    public function add(Challenge $challenge): string
    {
        $entries = $this->entries();
        $key = bin2hex(random_bytes(16));
        $entries[$key] = ['solution' => Challenge::normalize($challenge->solution), 'time' => $this->now()];

        // only the newest entries survive, so the session can't grow without limit
        $this->save(\array_slice($entries, -self::MAX_ENTRIES, null, true));

        return $key;
    }

    /**
     * Checks the answer for a key and removes the key in any case.
     */
    public function verify(string $key, string $answer): bool
    {
        $entries = $this->entries();
        $entry = $entries[$key] ?? null;
        unset($entries[$key]);
        $this->save($entries);

        $answer = Challenge::normalize($answer);

        return null !== $entry && '' !== $answer && hash_equals($entry['solution'], $answer);
    }

    /** @return array<string, array{solution: string, time: int}> valid (well-formed, not expired) entries */
    private function entries(): array
    {
        $stored = $this->session->get(self::SESSION_KEY, []);
        if (!\is_array($stored)) {
            return [];
        }

        $oldest = $this->now() - self::LIFETIME;

        return array_filter(
            $stored,
            static fn($entry, $key): bool => \is_string($key)
                && \is_array($entry)
                && \is_string($entry['solution'] ?? null)
                && \is_int($entry['time'] ?? null)
                && $entry['time'] >= $oldest,
            ARRAY_FILTER_USE_BOTH
        );
    }

    private function save(array $entries): void
    {
        $this->session->set(self::SESSION_KEY, $entries);
    }

    private function now(): int
    {
        return $this->clock instanceof \Closure ? ($this->clock)() : time();
    }
}
