<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use Tests\TestCase;

class CloudflarePreImportDnsTest extends TestCase
{
    public function test_audit_detects_wrong_www_ip_and_orange_cloud_proxy(): void
    {
        Http::fake([
            'https://api.cloudflare.com/client/v4/zones*' => function ($request) {
                $url = $request->url();
                if (str_contains($url, '/dns_records')) {
                    if (str_contains($url, 'type=A&')) {
                        return Http::response([
                            'success' => true,
                            'result' => [
                                ['id' => 'rec_apex', 'type' => 'A', 'name' => 'empyrion.space', 'content' => '51.77.78.51', 'proxied' => true],
                                ['id' => 'rec_www', 'type' => 'A', 'name' => 'www.empyrion.space', 'content' => '148.251.43.181', 'proxied' => false],
                            ],
                        ]);
                    }

                    return Http::response(['success' => true, 'result' => []]);
                }

                return Http::response([
                    'success' => true,
                    'result' => [
                        ['id' => 'zone_123', 'name' => 'empyrion.space', 'status' => 'active', 'name_servers' => []],
                    ],
                ]);
            },
        ]);

        $provider = new DnsProvider([
            'name' => 'CF Test',
            'driver' => 'cloudflare',
            'active' => 'y',
            'api_token_enc' => encrypt('dummy-token'),
        ]);
        $provider->id = 999;

        $driver = app(CloudflareDnsDriver::class);
        $audit = $driver->auditWebDnsForDomains($provider, ['empyrion.space'], '51.77.78.51', null, true);

        $this->assertArrayHasKey('empyrion.space', $audit);
        $this->assertFalse($audit['empyrion.space']['ok']);
        $this->assertTrue($audit['empyrion.space']['has_errors']);
        $this->assertTrue($audit['empyrion.space']['has_proxy_warnings']);

        $codes = array_column($audit['empyrion.space']['issues'], 'code');
        $this->assertContains('wrong_www_ip', $codes);
        $this->assertContains('proxied_apex', $codes);
    }

    public function test_fix_updates_mismatched_records_and_disables_proxy(): void
    {
        $putPayloads = [];

        Http::fake([
            'https://api.cloudflare.com/client/v4/zones*' => function ($request) use (&$putPayloads) {
                $url = $request->url();
                if ($request->method() === 'PUT') {
                    $putPayloads[$url] = $request->data();

                    return Http::response(['success' => true, 'result' => ['id' => 'updated']]);
                }
                if (str_contains($url, '/dns_records')) {
                    if (str_contains($url, 'type=A&')) {
                        return Http::response([
                            'success' => true,
                            'result' => [
                                ['id' => 'rec_apex', 'type' => 'A', 'name' => 'gameserver.tech', 'content' => '51.77.78.51', 'proxied' => true],
                                ['id' => 'rec_www', 'type' => 'A', 'name' => 'www.gameserver.tech', 'content' => '148.251.43.181', 'proxied' => true],
                            ],
                        ]);
                    }

                    return Http::response(['success' => true, 'result' => []]);
                }

                return Http::response([
                    'success' => true,
                    'result' => [
                        ['id' => 'zone_456', 'name' => 'gameserver.tech', 'status' => 'active', 'name_servers' => []],
                    ],
                ]);
            },
        ]);

        $provider = new DnsProvider([
            'name' => 'CF Test 2',
            'driver' => 'cloudflare',
            'active' => 'y',
            'api_token_enc' => encrypt('dummy-token'),
        ]);
        $provider->id = 998;

        $driver = app(CloudflareDnsDriver::class);
        $res = $driver->fixWebDnsForDomains($provider, ['gameserver.tech'], '51.77.78.51', null, true);

        $this->assertSame(1, $res['fixed_domains']);
        $this->assertSame(2, $res['changes']);
        $this->assertSame([], $res['errors']);
        $this->assertCount(2, $putPayloads);

        foreach ($putPayloads as $payload) {
            $this->assertSame('51.77.78.51', $payload['content']);
            $this->assertFalse($payload['proxied']);
        }
    }
}
