<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * One audit row per important action: who, from which IP, what, on which record, and the changed fields.
 * Secrets never reach the log: keys named in SECRET_KEYS are dropped at any depth.
 */
class AuditLogger
{
    public const SECRET_KEYS = [
        'password', 'password_confirmation', 'current_password', 'new_password',
        'token', 'remember_token', 'nid', 'otp',
    ];

    /**
     * @param  string  $action  e.g. auth.login, marks.update, fees.collect, user.disable
     * @param  Model|null  $subject  the record acted on (stored as entity + entity_id)
     * @param  array<string, mixed>  $details  changed fields or context
     * @param  int|null  $userId  defaults to the signed-in user
     */
    public function log(string $action, ?Model $subject = null, array $details = [], ?int $userId = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'entity' => $subject?->getTable(),
            'entity_id' => $subject ? (string) $subject->getKey() : null,
            'details' => ($clean = self::withoutSecrets($details)) ? $clean : null,
            'ip' => request()?->ip(),
        ]);
    }

    /** @param  array<mixed>  $data */
    public static function withoutSecrets(array $data): array
    {
        $out = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SECRET_KEYS, true)) {
                continue;
            }

            $out[$key] = is_array($value) ? self::withoutSecrets($value) : $value;
        }

        return $out;
    }
}
