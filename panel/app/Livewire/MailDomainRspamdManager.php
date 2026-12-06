<?php

namespace App\Livewire;

use App\Models\MailDomain;
use App\Services\DatalogService;
use App\Services\RspamdStatsService;
use App\Support\RivoLang;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class MailDomainRspamdManager extends Component
{
    public MailDomain $record;

    public int $policyId = 0;

    public string $newWbType = 'W';

    public string $newWbEmail = '';

    public function mount(): void
    {
        $user = $this->findOrNullSpamfilterUser();
        if ($user) {
            $this->policyId = (int) ($user->policy_id ?? 0);
        }
    }

    public function savePolicy(): void
    {
        if (! Schema::hasTable('spamfilter_users')) {
            return;
        }

        $domain = strtolower(trim((string) $this->record->domain));
        $emailKey = '@' . $domain;
        $serverId = (int) ($this->record->server_id ?: 1);

        $existing = DB::table('spamfilter_users')->where('email', $emailKey)->first();
        if ($existing) {
            $old = (array) $existing;
            DB::table('spamfilter_users')->where('id', $existing->id)->update([
                'policy_id' => $this->policyId,
            ]);
            $new = (array) DB::table('spamfilter_users')->where('id', $existing->id)->first();
            app(DatalogService::class)->record('spamfilter_users', 'UPDATE', 'id', $existing->id, $old, $new, $serverId);
        } else {
            $id = DB::table('spamfilter_users')->insertGetId([
                'sys_userid' => 1,
                'sys_groupid' => 1,
                'sys_perm_user' => 'riud',
                'sys_perm_group' => 'riud',
                'sys_perm_other' => '',
                'server_id' => $serverId,
                'priority' => 5,
                'policy_id' => $this->policyId,
                'email' => $emailKey,
                'fullname' => $domain,
                'local' => 'Y',
            ]);
            $new = (array) DB::table('spamfilter_users')->where('id', $id)->first();
            app(DatalogService::class)->record('spamfilter_users', 'INSERT', 'id', $id, [], $new, $serverId);
        }

        Notification::make()
            ->title(RivoLang::label('Rspamd-Richtlinie gespeichert', 'Rspamd policy saved'))
            ->body(RivoLang::label("Die Spamfilter-Richtlinie für @{$domain} wurde aktualisiert.", "Spamfilter policy for @{$domain} updated."))
            ->success()
            ->send();
    }

    public function addWbEntry(): void
    {
        $email = strtolower(trim($this->newWbEmail));
        if ($email === '' || strlen($email) > 255) {
            Notification::make()
                ->title(RivoLang::label('Bitte gültige E-Mail oder @Domain angeben', 'Please enter a valid email or @domain'))
                ->warning()
                ->send();

            return;
        }

        if (! Schema::hasTable('spamfilter_wblist') || ! Schema::hasTable('spamfilter_users')) {
            return;
        }

        $rid = $this->ensureSpamfilterUserId();
        $wb = $this->newWbType === 'B' ? 'B' : 'W';
        $serverId = (int) ($this->record->server_id ?: 1);

        $id = DB::table('spamfilter_wblist')->insertGetId([
            'sys_userid' => 1,
            'sys_groupid' => 1,
            'sys_perm_user' => 'riud',
            'sys_perm_group' => 'riud',
            'sys_perm_other' => '',
            'server_id' => $serverId,
            'wb' => $wb,
            'rid' => $rid,
            'email' => $email,
            'priority' => 5,
            'active' => 'y',
        ]);

        $new = (array) DB::table('spamfilter_wblist')->where('wblist_id', $id)->first();
        app(DatalogService::class)->record('spamfilter_wblist', 'INSERT', 'wblist_id', $id, [], $new, $serverId);

        $this->newWbEmail = '';

        Notification::make()
            ->title($wb === 'W' ? RivoLang::label('Zur Whitelist hinzugefügt', 'Added to Whitelist') : RivoLang::label('Zur Blacklist hinzugefügt', 'Added to Blacklist'))
            ->body($email)
            ->success()
            ->send();
    }

    public function deleteWbEntry(int $wblistId): void
    {
        if (! Schema::hasTable('spamfilter_wblist')) {
            return;
        }

        $rid = $this->findOrNullSpamfilterUser()?->id;
        if (! $rid) {
            return;
        }

        $row = DB::table('spamfilter_wblist')->where('wblist_id', $wblistId)->where('rid', $rid)->first();
        if (! $row) {
            return;
        }

        DB::table('spamfilter_wblist')->where('wblist_id', $wblistId)->delete();
        app(DatalogService::class)->record('spamfilter_wblist', 'DELETE', 'wblist_id', $wblistId, (array) $row, [], (int) ($row->server_id ?: 1));

        Notification::make()
            ->title(RivoLang::label('Eintrag entfernt', 'Entry removed'))
            ->success()
            ->send();
    }

    private function findOrNullSpamfilterUser(): ?object
    {
        if (! Schema::hasTable('spamfilter_users')) {
            return null;
        }

        $domain = strtolower(trim((string) $this->record->domain));

        return DB::table('spamfilter_users')->where('email', '@' . $domain)->first();
    }

    private function ensureSpamfilterUserId(): int
    {
        $existing = $this->findOrNullSpamfilterUser();
        if ($existing) {
            return (int) $existing->id;
        }

        $this->savePolicy();

        return (int) ($this->findOrNullSpamfilterUser()?->id ?? 0);
    }

    public function render()
    {
        $domain = strtolower(trim((string) $this->record->domain));
        $isAdmin = (bool) auth()->user()?->isAdmin();
        $rspamd = app(RspamdStatsService::class)->forDomain($domain, includeServerTotals: $isAdmin);

        $policies = Schema::hasTable('spamfilter_policy')
            ? DB::table('spamfilter_policy')->orderBy('id')->pluck('policy_name', 'id')->all()
            : [];

        $rid = $this->findOrNullSpamfilterUser()?->id;
        $wbList = ($rid && Schema::hasTable('spamfilter_wblist'))
            ? DB::table('spamfilter_wblist')->where('rid', $rid)->orderByDesc('wblist_id')->get()
            : collect();

        return view('livewire.mail-domain-rspamd-manager', [
            'rspamd' => $rspamd,
            'policies' => $policies,
            'wbList' => $wbList,
            'isAdmin' => $isAdmin,
        ]);
    }
}
