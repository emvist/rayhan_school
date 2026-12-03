<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Log-in limit, recorded in login_attempts (API.md: max 5 attempts per 15 minutes per username/IP).
 *
 * - 5 failures for one username from one IP locks that pair. Counting the pair, not the username
 *   alone, stops a stranger from locking a student out by typing their (guessable) student ID.
 * - 20 failures from one IP, for any usernames, locks the IP. Not 5: a school office shares one IP.
 * - 30 failures for one username, from all IPs together, locks the username (stops a spread-out attack).
 * - A successful log-in clears the pair's earlier failures, and the username's.
 */
class LoginThrottle
{
    public const WINDOW_MINUTES = 15;

    public const MAX_PER_USERNAME_AND_IP = 5;

    public const MAX_PER_IP = 20;

    public const MAX_PER_USERNAME = 30;

    /** Seconds until the caller may try again, or 0 when not locked. */
    public function lockedFor(string $username, string $ip): int
    {
        $since = now()->subMinutes(self::WINDOW_MINUTES);

        $lastSuccess = DB::table('login_attempts')
            ->where(['username' => $username, 'ip' => $ip, 'success' => true])
            ->where('created_at', '>=', $since)
            ->max('created_at');

        $pairFailures = DB::table('login_attempts')
            ->where(['username' => $username, 'ip' => $ip, 'success' => false])
            ->where('created_at', '>=', $lastSuccess ?? $since)
            ->orderByDesc('created_at')
            ->limit(self::MAX_PER_USERNAME_AND_IP)
            ->pluck('created_at');

        $lastUserSuccess = DB::table('login_attempts')
            ->where(['username' => $username, 'success' => true])
            ->where('created_at', '>=', $since)
            ->max('created_at');

        $userFailures = DB::table('login_attempts')
            ->where(['username' => $username, 'success' => false])
            ->where('created_at', '>=', $lastUserSuccess ?? $since)
            ->orderByDesc('created_at')
            ->limit(self::MAX_PER_USERNAME)
            ->pluck('created_at');

        $ipFailures = DB::table('login_attempts')
            ->where(['ip' => $ip, 'success' => false])
            ->where('created_at', '>=', $since)
            ->orderByDesc('created_at')
            ->limit(self::MAX_PER_IP)
            ->pluck('created_at');

        $wait = 0;

        $checks = [
            [$pairFailures, self::MAX_PER_USERNAME_AND_IP],
            [$userFailures, self::MAX_PER_USERNAME],
            [$ipFailures, self::MAX_PER_IP],
        ];

        foreach ($checks as [$failures, $max]) {
            if ($failures->count() >= $max) {
                // Locked until the oldest of the last $max failures leaves the window.
                $unlockAt = Carbon::parse($failures->last())->addMinutes(self::WINDOW_MINUTES);
                $wait = max($wait, (int) ceil(now()->diffInSeconds($unlockAt, false)));
            }
        }

        return max($wait, 0);
    }

    public function record(string $username, string $ip, bool $success): void
    {
        DB::table('login_attempts')->insert([
            'username' => mb_substr($username, 0, 50),
            'ip' => $ip,
            'success' => $success,
            'created_at' => now(),
        ]);
    }
}
