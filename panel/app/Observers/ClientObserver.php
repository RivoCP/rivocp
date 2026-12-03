<?php

namespace App\Observers;

use App\Models\Client;
use App\Models\IspconfigUser;
use App\Services\Provisioning\PasswordHasher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClientObserver
{
    public function creating(Client $client): void
    {
        $user = Auth::user();

        if ($user instanceof IspconfigUser && ! $user->isAdmin() && empty($client->parent_client_id)) {
            $client->parent_client_id = (int) $user->client_id;
        }

        if (! empty($client->password)) {
            $client->password = PasswordHasher::cryptSha512((string) $client->password);
        }

        if (empty($client->language)) {
            $client->language = 'en';
        }

        if (empty($client->canceled)) {
            $client->canceled = 'n';
        }

        if (empty($client->added_date)) {
            $client->added_date = date('Y-m-d');
        }

        if (empty($client->added_by) && $user instanceof IspconfigUser) {
            $client->added_by = (string) $user->username;
        }
    }

    public function created(Client $client): void
    {
        $clientId = (int) $client->client_id;
        $groupName = 'client' . $clientId;

        $groupId = (int) DB::table('sys_group')->insertGetId([
            'name' => $groupName,
            'description' => '',
            'client_id' => $clientId,
        ]);

        // Ensure sys_user exists for this client/reseller
        if (! empty($client->username)) {
            $isReseller = (int) ($client->limit_client ?? 0) !== 0;
            $modules = $isReseller
                ? 'dashboard,client,sites,mail,dns,tools'
                : 'dashboard,sites,mail,dns,tools';

            $existing = DB::table('sys_user')
                ->where('client_id', $clientId)
                ->orWhere('username', (string) $client->username)
                ->first();

            if (! $existing) {
                DB::table('sys_user')->insert([
                    'sys_userid' => (int) ($client->sys_userid ?: 1),
                    'sys_groupid' => $groupId,
                    'sys_perm_user' => 'riud',
                    'sys_perm_group' => 'riud',
                    'sys_perm_other' => '',
                    'username' => (string) $client->username,
                    'passwort' => (string) ($client->password ?? ''),
                    'modules' => $modules,
                    'startmodule' => 'dashboard',
                    'app_theme' => 'default',
                    'typ' => 'user',
                    'active' => $client->canceled === 'y' ? 0 : 1,
                    'language' => (string) ($client->language ?: 'en'),
                    'groups' => (string) $groupId,
                    'default_group' => $groupId,
                    'client_id' => $clientId,
                    'id_rsa' => '',
                    'ssh_rsa' => '',
                ]);
            }
        }

        // If owned by a reseller, grant the reseller access to the new client's sys_group
        if ((int) $client->parent_client_id > 0) {
            $resellerUser = DB::table('sys_user')
                ->where('client_id', (int) $client->parent_client_id)
                ->first();

            if ($resellerUser) {
                $groups = array_filter(array_map('trim', explode(',', (string) $resellerUser->groups)));
                if (! in_array((string) $groupId, $groups, true)) {
                    $groups[] = (string) $groupId;
                    DB::table('sys_user')
                        ->where('userid', (int) $resellerUser->userid)
                        ->update(['groups' => implode(',', $groups)]);
                }
            }
        }
    }

    public function updating(Client $client): void
    {
        if ($client->isDirty('password') && ! empty($client->password)) {
            $client->password = PasswordHasher::cryptSha512((string) $client->password);
        }
    }

    public function updated(Client $client): void
    {
        $updates = [];

        if ($client->wasChanged('canceled')) {
            $updates['active'] = $client->canceled === 'y' ? 0 : 1;
        }
        if ($client->wasChanged('password') && ! empty($client->password)) {
            $updates['passwort'] = (string) $client->password;
        }
        if ($client->wasChanged('language') && ! empty($client->language)) {
            $updates['language'] = (string) $client->language;
        }
        if ($client->wasChanged('username') && ! empty($client->username)) {
            $updates['username'] = (string) $client->username;
        }

        if (! empty($updates)) {
            DB::table('sys_user')
                ->where('client_id', (int) $client->client_id)
                ->update($updates);
        }
    }

    public function deleted(Client $client): void
    {
        DB::table('sys_user')->where('client_id', (int) $client->client_id)->delete();
        DB::table('sys_group')->where('client_id', (int) $client->client_id)->delete();
    }
}
