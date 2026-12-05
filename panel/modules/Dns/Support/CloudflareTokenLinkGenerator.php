<?php

namespace RivoCP\Dns\Support;

final class CloudflareTokenLinkGenerator
{
    public const DASHBOARD_BASE_URL = 'https://dash.cloudflare.com/profile/api-tokens';

    /**
     * Catalog of Cloudflare API token permission presets supported by RivoCP.
     *
     * @return array<string, array{key: string, type: string, label_de: string, label_en: string, required: bool}>
     */
    public static function catalog(): array
    {
        return [
            'zone_read' => [
                'key' => 'zone',
                'type' => 'read',
                'label_de' => 'Zone → Zone → Read (Pflicht: Zonen auflisten & Zone-IDs erkennen)',
                'label_en' => 'Zone → Zone → Read (Required: list zones & resolve Zone IDs)',
                'required' => true,
            ],
            'dns_edit' => [
                'key' => 'dns',
                'type' => 'edit',
                'label_de' => 'Zone → DNS → Edit (Pflicht: DNS-Einträge verwalten, Auto-Fix & ACME DNS-01)',
                'label_en' => 'Zone → DNS → Edit (Required: manage DNS records, Auto-Fix & ACME DNS-01)',
                'required' => true,
            ],
            'zone_settings_read' => [
                'key' => 'zone_settings',
                'type' => 'read',
                'label_de' => 'Zone → Zone Settings → Read (Optional: SSL/TLS- & Proxy-Healthcheck)',
                'label_en' => 'Zone → Zone Settings → Read (Optional: SSL/TLS & Proxy health checks)',
                'required' => false,
            ],
            'ssl_edit' => [
                'key' => 'ssl',
                'type' => 'edit',
                'label_de' => 'Zone → SSL and Certificates → Edit (Optional: Edge-/Origin-Zertifikate)',
                'label_en' => 'Zone → SSL and Certificates → Edit (Optional: manage Edge/Origin certs)',
                'required' => false,
            ],
            'firewall_edit' => [
                'key' => 'firewall_services',
                'type' => 'edit',
                'label_de' => 'Zone → Firewall Services → Edit (Optional: CrowdSec Cloudflare Bouncer)',
                'label_en' => 'Zone → Firewall Services → Edit (Optional: CrowdSec Cloudflare Bouncer)',
                'required' => false,
            ],
            'account_settings_read' => [
                'key' => 'account_settings',
                'type' => 'read',
                'label_de' => 'Account → Account Settings → Read (Optional: Account-ID verifizieren)',
                'label_en' => 'Account → Account Settings → Read (Optional: verify Account ID)',
                'required' => false,
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function defaultSelection(): array
    {
        return ['zone_read', 'dns_edit'];
    }

    /**
     * @return array<string, string>
     */
    public static function optionsForLocale(?string $locale = null): array
    {
        $isDe = ($locale ?? app()->getLocale()) === 'de';
        $options = [];

        foreach (self::catalog() as $id => $meta) {
            $options[$id] = $isDe ? $meta['label_de'] : $meta['label_en'];
        }

        return $options;
    }

    /**
     * Build a pre-filled Cloudflare API Token creation URL.
     *
     * @param  array<int, string>  $selectedIds
     */
    public static function buildUrl(
        array $selectedIds,
        string $tokenName = 'RivoCP DNS',
        string $accountId = '*',
        string $zoneScope = 'all',
    ): string {
        $catalog = self::catalog();
        $permissionGroups = [];

        foreach ($selectedIds as $id) {
            if (! isset($catalog[$id])) {
                continue;
            }
            $permissionGroups[] = [
                'key' => $catalog[$id]['key'],
                'type' => $catalog[$id]['type'],
            ];
        }

        if ($permissionGroups === []) {
            foreach (self::defaultSelection() as $id) {
                $permissionGroups[] = [
                    'key' => $catalog[$id]['key'],
                    'type' => $catalog[$id]['type'],
                ];
            }
        }

        $cleanName = trim($tokenName) !== '' ? trim($tokenName) : 'RivoCP DNS';
        $cleanAccount = trim($accountId) !== '' ? trim($accountId) : '*';

        $params = [
            'permissionGroupKeys' => json_encode($permissionGroups, JSON_UNESCAPED_SLASHES),
            'accountId' => $cleanAccount,
            'name' => $cleanName,
        ];

        if ($zoneScope === 'all') {
            $params['zoneId'] = 'all';
        }

        return self::DASHBOARD_BASE_URL . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }
}
