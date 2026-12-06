<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class RivoUser extends Authenticatable implements FilamentUser, HasName
{
    use HasApiTokens;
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
        $display = trim((string) ($this->display_name ?? ''));

        return $display !== '' ? $display : (string) $this->username;
    }

    public function isAdmin(): bool
    {
        return $this->typ === 'admin';
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function isReseller(): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        $client = $this->client;

        return $client !== null && (int) $client->limit_client !== 0;
    }

    /**
     * All sys_group.groupid values this user is authorized to access.
     *
     * @return array<int>
     */
    public function accessibleGroupIds(): array
    {
        $ids = [];

        if (! empty($this->groups)) {
            foreach (explode(',', (string) $this->groups) as $gid) {
                $gid = (int) trim($gid);
                if ($gid > 0) {
                    $ids[] = $gid;
                }
            }
        }

        if ((int) $this->default_group > 0) {
            $ids[] = (int) $this->default_group;
        }

        if ($this->client_id > 0) {
            $subClientIds = $this->accessibleClientIds();
            if (! empty($subClientIds)) {
                $dbGroups = \Illuminate\Support\Facades\DB::table('sys_group')
                    ->whereIn('client_id', $subClientIds)
                    ->pluck('groupid')
                    ->map(fn ($v) => (int) $v)
                    ->all();
                $ids = array_merge($ids, $dbGroups);
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * All client.client_id values this user owns or manages (self + reseller sub-clients).
     *
     * @return array<int>
     */
    public function accessibleClientIds(): array
    {
        if ((int) $this->client_id <= 0) {
            return [];
        }

        $ids = [(int) $this->client_id];

        $subClients = \Illuminate\Support\Facades\DB::table('client')
            ->where('parent_client_id', (int) $this->client_id)
            ->pluck('client_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        return array_values(array_unique(array_merge($ids, $subClients)));
    }
}
