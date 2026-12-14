<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable, TwoFactorAuthenticatable;

    protected $attributes = [
        'is_active' => true,
        'two_factor_email_enabled' => false,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'two_factor_email_enabled',
        'rgpd_accepted_at',
        'anonymized_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_email_enabled' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'rgpd_accepted_at' => 'datetime',
            'anonymized_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('users')
            ->logOnly(['name', 'email', 'is_active', 'two_factor_email_enabled', 'anonymized_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(AccessLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::ADMIN->value);
    }

    public function hasTotpTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function hasEmailTwoFactor(): bool
    {
        return (bool) $this->two_factor_email_enabled;
    }

    public function requiresTwoFactorChallenge(): bool
    {
        return $this->hasTotpTwoFactor() || $this->hasEmailTwoFactor();
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\PasswordSetupNotification($token));
    }
}
