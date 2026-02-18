<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Order;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'role',
        'pseudo',
        'email',
        'password',
        'google_id',
        'avatar',
        'auth_provider',
        'birth_date',
        'status',
        'last_login_at',
        'newsletter_subscribed',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'last_login_at' => 'datetime',
            'newsletter_subscribed' => 'boolean',
        ];
    }

    // Méthodes d'état
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isBanned(): bool
    {
        return $this->status === 'banned';
    }

    public function canLogin(): bool
    {
        return $this->isActive() && !$this->isBanned();
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function isGoogleUser(): bool
    {
        return $this->auth_provider === 'google';
    }

    // Méthodes utilitaires
    public function updateLastLogin(): void
    {
        $this->update(['last_login_at' => now()]);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->pseudo;
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return $this->avatar;
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->pseudo) . '&background=random';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
