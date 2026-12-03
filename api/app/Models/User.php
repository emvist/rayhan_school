<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['username', 'password', 'role_id', 'name', 'phone', 'email', 'is_active', 'must_change_password', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Role code => portal. The portal comes from the role, not from the log-in tab.
     * Guardian has no portal yet, so guardians cannot log in.
     */
    public const PORTALS = [
        'student' => 'student',
        'admin' => 'admin',
        'teacher' => 'admin',
        'accountant' => 'admin',
        'superadmin' => 'superadmin',
    ];

    /** Permission codes, loaded once per request (each request gets a fresh User). */
    private ?array $permissionCodesCache = null;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function portal(): ?string
    {
        return self::PORTALS[$this->role->code] ?? null;
    }

    public function canLogIn(): bool
    {
        return $this->is_active && $this->portal() !== null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role->code === 'superadmin';
    }

    /** @return list<string> Sorted permission codes. The Super Admin has every code. */
    public function permissionCodes(): array
    {
        if ($this->permissionCodesCache === null) {
            $codes = $this->isSuperAdmin()
                ? Permission::pluck('code')
                : $this->role->permissions()->pluck('code');

            $this->permissionCodesCache = $codes->sort()->values()->all();
        }

        return $this->permissionCodesCache;
    }
}
