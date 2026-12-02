<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // Defaults for nullable columns, so a freshly created model has them set
    // (strict mode throws on attributes that were never loaded).
    protected $attributes = [
        'avatar_path' => null,
        'two_factor_secret' => null,
        'two_factor_confirmed_at' => null,
        'two_factor_last_timestep' => null,
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_timestep' => 'integer',
        ];
    }

    public function miners(): HasMany
    {
        return $this->hasMany(Miner::class);
    }

    public function isSharedDemoAccount(): bool
    {
        $demo = config('mining.demo_email');

        return $demo !== null && $demo !== '' && strcasecmp($this->email, $demo) === 0;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }
}
