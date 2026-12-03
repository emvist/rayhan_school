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
 * - A successful log-in clears the pair's earlier failures.
 */
class LoginThrottle
{
    public const WINDOW_MINUTES = 15;

    public const MAX_PER_USERNAME_AND_IP = 5;

    public const MAX_PER_IP = 20;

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

        $ipFailures = DB::table('login_attempts')
            ->where(['ip' => $ip, 'success' => false])
            ->where('created_at', '>=', $since)
            ->orderByDesc('created_at')
            ->limit(self::MAX_PER_IP)
            ->pluck('created_at');

        $wait = 0;

        foreach ([[$pairFailures, self::MAX_PER_USERNAME_AND_IP], [$ipFailures, self::MAX_PER_IP]] as [$failures, $max]) {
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
