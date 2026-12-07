<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Hidden(['password', 'google_id', 'trial_used_at'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable. `role` is deliberately absent: it decides admin
     * access, so code sets it explicitly with `forceFill` and request input can never reach it.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'namalengkap',
        'email',
        'password',
        'nomorhp',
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
            'trial_used_at' => 'datetime',
            'notification_preferences' => 'array',
            'password' => 'hashed',
        ];
    }

    /**
     * False for an account created through Google that has not set a password yet (D-029).
     */
    public function hasPassword(): bool
    {
        return filled($this->getAuthPassword());
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function tenant(): HasOne
    {
        return $this->hasOne(Tenant::class, 'iduser');
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'iduser');
    }
}
