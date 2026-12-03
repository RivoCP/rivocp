<?php

namespace App\Observers;

use App\Models\WebDomain;
use App\Services\DatalogService;
use App\Services\Provisioning\QuotaService;
use App\Services\Provisioning\ServerConfigHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WebDomainObserver
{
    public function creating(WebDomain $domain): void
    {
        app(QuotaService::class)->assertWithinLimit('limit_web_domain', 'web_domain', ['type' => 'vhost']);

        $domain->type = $domain->type ?: 'vhost';
        $domain->vhost_type = $domain->vhost_type ?: 'name';
        $domain->ip_address = $domain->ip_address ?: '*';
        $domain->ipv6_address = $domain->ipv6_address ?? '';
        $domain->php = $domain->php ?: 'php-fpm';
        $domain->pm = $domain->pm ?: 'ondemand';
        $domain->pm_max_children = $domain->pm_max_children ?? 10;
        $domain->pm_process_idle_timeout = $domain->pm_process_idle_timeout ?? 10;
        $domain->pm_max_requests = $domain->pm_max_requests ?? 0;
        $domain->hd_quota = $domain->hd_quota ?? -1;
        $domain->traffic_quota = $domain->traffic_quota ?? -1;
        $domain->stats_type = $domain->stats_type ?: 'goaccess';
        $domain->allow_override = $domain->allow_override ?: 'All';
        $domain->active = $domain->active ?: 'y';
        $domain->added_date = $domain->added_date ?: date('Y-m-d');
        $domain->added_by = $domain->added_by ?: (Auth::user()?->username ?? 'admin');
    }

    public function created(WebDomain $domain): void
    {
        if ($domain->type !== 'vhost' || ! empty($domain->system_user)) {
            return;
        }

        $clientId = (int) DB::table('sys_group')
            ->where('groupid', (int) ($domain->sys_groupid ?: 1))
            ->value('client_id');

        $webConfig = app(ServerConfigHelper::class)->section((int) ($domain->server_id ?: 1), 'web');
        $pathTemplate = $webConfig['website_path'] ?? '/var/www/clients/client[client_id]/web[website_id]';

        $systemUser = 'web' . $domain->domain_id;
        $systemGroup = 'client' . $clientId;
        $documentRoot = str_replace(
            ['[client_id]', '[website_id]', '[website_domain]'],
            [(string) $clientId, (string) $domain->domain_id, (string) $domain->domain],
            $pathTemplate
        );

        $before = $domain->getAttributes();

        $domain->system_user = $systemUser;
        $domain->system_group = $systemGroup;
        $domain->document_root = $documentRoot;
        $domain->saveQuietly();

        // Record updated system_user/document_root into sys_datalog so server.sh provisions vhost cleanly
        app(DatalogService::class)->record(
            table: 'web_domain',
            action: 'u',
            primaryField: 'domain_id',
            primaryId: $domain->domain_id,
            oldRecord: $before,
            newRecord: $domain->getAttributes(),
            serverId: (int) ($domain->server_id ?? 1),
        );
    }
}
