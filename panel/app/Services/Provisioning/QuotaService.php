<?php

namespace App\Services\Provisioning;

use App\Models\Client;
use App\Models\IspconfigUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Enforces ISPConfig client & reseller resource quotas before creation.
 * -1 = unlimited, 0 = disabled, >0 = maximum allowed count.
 */
class QuotaService
{
    public function assertWithinLimit(string $limitColumn, string $table, ?array $extraWhere = null): void
    {
        $user = Auth::user();

        if (! $user instanceof IspconfigUser || $user->isAdmin()) {
            return;
        }

        if ((int) $user->client_id <= 0) {
            return;
        }

        $client = Client::query()->where('client_id', (int) $user->client_id)->first();
        if (! $client || ! isset($client->{$limitColumn})) {
            return;
        }

        $limit = (int) $client->{$limitColumn};
        if ($limit === -1) {
            return; // Unlimited
        }

        $groupIds = $user->accessibleGroupIds();
        $query = DB::table($table)->whereIn('sys_groupid', $groupIds);

        if ($extraWhere) {
            foreach ($extraWhere as $col => $val) {
                $query->where($col, $val);
            }
        }

        $current = $query->count();

        if ($limit === 0 || $current >= $limit) {
            throw ValidationException::withMessages([
                'quota' => "Resource limit reached for {$limitColumn} ({$current} / {$limit}).",
            ]);
        }
    }
}
