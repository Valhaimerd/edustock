<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_LOCKED = 'locked';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'phone',
        'avatar_path',
        'status',
        'primary_role_code',
        'failed_login_count',
        'locked_until',
        'last_login_at',
        'mfa_enabled',
        'mfa_code_hash',
        'mfa_expires_at',
        'mfa_attempt_count',
        'captcha_required_until',
        'row_version',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'mfa_enabled' => 'boolean',
            'mfa_expires_at' => 'datetime',
            'mfa_attempt_count' => 'integer',
            'captcha_required_until' => 'datetime',
            'failed_login_count' => 'integer',
            'row_version' => 'integer',
            'password' => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot(['assigned_by', 'assigned_at'])->withTimestamps();
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    public function borrowRequests(): HasMany
    {
        return $this->hasMany(BorrowRequest::class, 'borrower_id');
    }

    public function userSessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    public function hasRole(string $code): bool
    {
        return $this->roles()->where('code', $code)->exists();
    }

    public function hasPermission(string $permission): bool
    {
        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();
    }

    public function isActiveForLogin(): bool
    {
        if ($this->status === self::STATUS_LOCKED && $this->locked_until?->isPast()) {
            $this->forceFill([
                'status' => self::STATUS_ACTIVE,
                'locked_until' => null,
                'failed_login_count' => 0,
            ])->save();

            return true;
        }

        return $this->status === self::STATUS_ACTIVE;
    }

    public function requiresMfa(): bool
    {
        $globalMfa = app(\App\Services\SettingsService::class)->boolean('security', 'mfa_enforced', false);

        return $globalMfa || $this->mfa_enabled || $this->hasRole(Role::ADMIN);
    }
}
