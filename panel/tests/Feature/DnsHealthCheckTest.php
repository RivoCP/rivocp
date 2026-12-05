<?php

namespace Tests\Feature;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Services\DnsHealthCheckerService;
use Tests\TestCase;

class DnsHealthCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('dns_soa', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('server_id')->default(1);
            $t->string('origin', 255);
            $t->string('ns', 255)->default('ns1.example.com.');
            $t->string('mbox', 255)->default('hostmaster.example.com.');
            $t->integer('serial')->default(1);
            $t->integer('refresh')->default(7200);
            $t->integer('retry')->default(540);
            $t->integer('expire')->default(604800);
            $t->integer('minimum')->default(3600);
            $t->integer('ttl')->default(3600);
            $t->string('active', 1)->default('Y');
        });

        Schema::create('dns_rr', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('sys_userid')->default(1);
            $t->integer('sys_groupid')->default(1);
            $t->string('sys_perm_user', 5)->default('riud');
            $t->string('sys_perm_group', 5)->default('riud');
            $t->string('sys_perm_other', 5)->default('');
            $t->integer('server_id')->default(1);
            $t->integer('zone');
            $t->string('name', 255);
            $t->string('type', 16);
            $t->text('data');
            $t->integer('aux')->default(0);
            $t->integer('ttl')->default(3600);
            $t->string('active', 1)->default('Y');
        });

        Schema::create('rivo_dns_providers', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name', 120);
            $t->string('driver', 32);
            $t->string('endpoint_url', 255)->nullable();
            $t->text('api_token_encrypted')->nullable();
            $t->string('active', 1)->default('y');
        });

        Schema::create('rivo_dns_zone_bindings', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('zone_id');
            $t->integer('provider_id');
            $t->string('external_zone_id', 120)->nullable();
            $t->string('sync_mode', 32)->default('push');
            $t->text('last_error')->nullable();
            $t->timestamp('last_synced_at')->nullable();
        });

        Schema::create('rivo_dns_record_meta', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('record_id');
            $t->integer('provider_id');
            $t->string('external_record_id', 120)->nullable();
            $t->string('proxied', 1)->default('n');
            $t->string('comment', 255)->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        Schema::create('sys_datalog', function (Blueprint $t) {
            $t->increments('datalog_id');
            $t->integer('server_id')->default(1);
            $t->string('dbtable', 64);
            $t->string('dbidx', 64);
            $t->string('action', 4);
            $t->integer('tstamp')->default(0);
            $t->string('user', 64)->default('admin');
            $t->text('data')->nullable();
            $t->string('status', 16)->default('pending');
            $t->text('error')->nullable();
            $t->string('session_id', 64)->nullable();
        });
    }

    public function test_detects_and_auto_fixes_local_and_cloudflare_dns_issues(): void
    {
        $zone = DnsZone::withoutGlobalScopes()->create([
            'server_id' => 1,
            'origin' => 'drloki.fun.',
            'active' => 'Y',
        ]);

        // Bad IPv4, bad TTL, duplicate SPF, missing DMARC & CAA
        DnsRecord::withoutGlobalScopes()->create(['zone' => $zone->id, 'name' => 'bad.drloki.fun.', 'type' => 'A', 'data' => '999.1.2.3', 'ttl' => 10, 'active' => 'Y']);
        DnsRecord::withoutGlobalScopes()->create(['zone' => $zone->id, 'name' => 'drloki.fun.', 'type' => 'TXT', 'data' => 'v=spf1 mx ~all', 'ttl' => 3600, 'active' => 'Y']);
        DnsRecord::withoutGlobalScopes()->create(['zone' => $zone->id, 'name' => 'drloki.fun.', 'type' => 'TXT', 'data' => 'v=spf1 a -all', 'ttl' => 3600, 'active' => 'Y']);

        $providerId = (int) DB::table('rivo_dns_providers')->insertGetId([
            'name' => 'Cloudflare Main',
            'driver' => 'cloudflare',
            'endpoint_url' => 'https://api.cloudflare.com/client/v4',
            'api_token_encrypted' => Crypt::encryptString('cf-test-token'),
            'active' => 'y',
        ]);

        DB::table('rivo_dns_zone_bindings')->insert([
            'zone_id' => $zone->id,
            'provider_id' => $providerId,
            'external_zone_id' => 'zone-123',
        ]);

        $mailProxied = true;
        Http::fake([
            'https://api.cloudflare.com/client/v4/zones/zone-123/dns_records*' => function ($req) use (&$mailProxied) {
                if ($req->method() === 'PATCH') {
                    $mailProxied = false;

                    return Http::response(['success' => true, 'result' => ['id' => 'cf-rec-1', 'proxied' => false]], 200);
                }
                if ($req->method() === 'POST' || $req->method() === 'PUT') {
                    return Http::response(['success' => true, 'result' => ['id' => 'cf-new']], 200);
                }

                return Http::response([
                    'success' => true,
                    'result' => [
                        ['id' => 'cf-rec-1', 'name' => 'mail.drloki.fun', 'type' => 'A', 'content' => '51.77.78.51', 'proxied' => $mailProxied],
                    ],
                ], 200);
            },
        ]);

        $checker = app(DnsHealthCheckerService::class);
        $before = $checker->auditZone($zone);

        $this->assertFalse($before['healthy']);
        $this->assertTrue($before['cloudflare_checked']);
        $codes = collect($before['issues'])->pluck('code')->all();
        $this->assertContains('invalid_ipv4', $codes);
        $this->assertContains('invalid_ttl', $codes);
        $this->assertContains('duplicate_spf', $codes);
        $this->assertContains('missing_dmarc', $codes);
        $this->assertContains('missing_caa', $codes);
        $this->assertContains('cf_proxied_mail_host', $codes);

        // Run 1-click Auto-Fix
        $fix = $checker->autoFixZone($zone);
        $this->assertGreaterThanOrEqual(5, $fix['fixed']);
        $this->assertFalse($mailProxied);

        // Only the non-auto-fixable invalid IPv4 remains
        $after = $checker->auditZone($zone);
        $afterCodes = collect($after['issues'])->pluck('code')->all();
        $this->assertSame(['invalid_ipv4'], $afterCodes);
    }
}
