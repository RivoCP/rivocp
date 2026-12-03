<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;

class IspconfigUser extends Authenticatable implements FilamentUser, HasName
{
    protected $table = 'sys_user';

    protected $primaryKey = 'userid';

    public $timestamps = false;

    protected $hidden = [
        'passwort',
        'otp_data',
    ];

    protected $casts = [
        'active' => 'boolean',
        'client_id' => 'integer',
        'default_group' => 'integer',
    ];

    public function getAuthPasswordName(): string
    {
        return 'passwort';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->passwort;
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->active;
    }

    public function getFilamentName(): string
    {
        return (string) $this->username;
    }

    public function isAdmin(): bool
    {
        return $this->typ === 'admin';
    }
}
