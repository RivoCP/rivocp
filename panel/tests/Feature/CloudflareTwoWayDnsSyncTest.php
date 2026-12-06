<?php

namespace Tests\Feature;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use App\Observers\DnsRecordObserver;
use App\Observers\DnsZoneObserver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Dns\Models\DnsZoneBinding;
use Tests\TestCase;

class CloudflareTwoWayDnsSyncTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('web_domain', function (Blueprint $table) {
            $table->increments('domain_id');
            $table->string('domain')->default('');
        });

        Schema::create('dns_soa', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('server_id')->default(1);
            $table->string('origin')->default('');
            $table->string('ns')->default('');
            $table->string('mbox')->default('');
            $table->unsignedBigInteger('serial')->default(2026120601);
            $table->integer('refresh')->default(7200);
            $table->integer('retry')->default(540);
            $table->integer('expire')->default(604800);
            $table->integer('minimum')->default(3600);
            $table->integer('ttl')->default(3600);
            $table->string('active')->default('Y');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user')->default('riud');
            $table->string('sys_perm_group')->default('riud');
            $table->string('sys_perm_other')->default('');
        });

        Schema::create('dns_rr', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('server_id')->default(1);
            $table->integer('zone')->default(0);
            $table->string('name')->default('');
            $table->string('type')->default('A');
            $table->text('data');
            $table->integer('aux')->default(0);
            $table->integer('ttl')->default(3600);
            $table->string('active')->default('Y');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user')->default('riud');
            $table->string('sys_perm_group')->default('riud');
            $table->string('sys_perm_other')->default('');
        });

        Schema::create('rivo_dns_providers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('driver')->default('cloudflare');
            $table->string('endpoint_url')->nullable();
            $table->string('account_id')->nullable();
            $table->text('api_token_encrypted')->nullable();
            $table->text('credentials_encrypted')->nullable();
            $table->string('default_proxied')->default('n');
            $table->string('active')->default('y');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user')->default('riud');
            $table->string('sys_perm_group')->default('riud');
            $table->string('sys_perm_other')->default('');
        });

        Schema::create('rivo_dns_zone_bindings', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('zone_id');
            $table->integer('provider_id');
            $table->string('external_zone_id');
            $table->string('sync_mode')->default('bidirectional');
            $table->string('proxied_default')->default('n');
            $table->string('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user')->default('riud');
            $table->string('sys_perm_group')->default('riud');
            $table->string('sys_perm_other')->default('');
        });

        Schema::create('rivo_dns_record_meta', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('record_id');
            $table->integer('provider_id');
            $table->string('external_record_id')->nullable();
            $table->string('proxied')->default('n');
        });

        Schema::create('sys_datalog', function (Blueprint $table) {
            $table->increments('datalog_id');
            $table->integer('server_id')->default(1);
            $table->string('dbtable')->default('');
            $table->string('dbidx')->default('');
            $table->string('action')->default('u');
            $table->integer('tstamp')->default(0);
            $table->string('user')->default('admin');
            $table->text('data')->nullable();
            $table->string('status')->default('pending');
            $table->text('error')->nullable();
            $table->string('session_id')->default('');
        });

        DnsZone::observe(DnsZoneObserver::class);
        DnsRecord::observe(DnsRecordObserver::class);
    }

    public function test_import_all_zones_pulls_records_and_live_crud_syncs_two_way(): void
    {
        Http::fake([
            'https://api.cloudflare.com/client/v4/zones?per_page=50' => Http::response([
                'success' => true,
                'result' => [
                    ['id' => 'cf-zone-1', 'name' => 'le-wi.xyz', 'status' => 'active', 'name_servers' => ['ns1.cloudflare.com']],
                    ['id' => 'cf-zone-99', 'name' => 'unrelated-account-domain.de', 'status' => 'active', 'name_servers' => ['ns1.cloudflare.com']],
                ],
            ]),
            'https://api.cloudflare.com/client/v4/zones/cf-zone-1' => Http::response([
                'success' => true,
                'result' => ['id' => 'cf-zone-1', 'name' => 'le-wi.xyz', 'name_servers' => ['ns1.cloudflare.com']],
            ]),
            'https://api.cloudflare.com/client/v4/zones/cf-zone-1/dns_records?per_page=100' => Http::response([
                'success' => true,
                'result' => [
                    ['id' => 'rec-1', 'type' => 'A', 'name' => 'le-wi.xyz', 'content' => '51.89.45.231', 'ttl' => 1, 'proxied' => true],
                    ['id' => 'rec-2', 'type' => 'MX', 'name' => 'le-wi.xyz', 'content' => 'mail.le-wi.xyz', 'priority' => 10, 'ttl' => 3600, 'proxied' => false],
                ],
                'result_info' => ['total_pages' => 1],
            ]),
            'https://api.cloudflare.com/client/v4/zones/cf-zone-1/dns_records' => Http::response([
                'success' => true,
                'result' => ['id' => 'rec-3-new'],
            ]),
            'https://api.cloudflare.com/client/v4/zones/cf-zone-1/dns_records/rec-3-new' => Http::response([
                'success' => true,
                'result' => ['id' => 'rec-3-new'],
            ]),
        ]);

        $provider = DnsProvider::withoutGlobalScopes()->create([
            'name' => 'Cloudflare',
            'driver' => 'cloudflare',
            'api_token_encrypted' => encrypt('cf-test-token'),
            'active' => 'y',
        ]);

        DB::table('web_domain')->insert(['domain' => 'le-wi.xyz']);

        $driver = app(CloudflareDnsDriver::class);
        $import = $driver->importManagedZones($provider);

        $this->assertSame(1, $import['zones']);
        $this->assertSame(1, $import['skipped']);
        $this->assertSame(['le-wi.xyz'], $import['zone_names']);
        $this->assertSame(2, $import['records']);
        $this->assertSame(2, DnsRecord::withoutGlobalScopes()->count());
        $this->assertSame('y', DB::table('rivo_dns_record_meta')->where('external_record_id', 'rec-1')->value('proxied'));

        // Creating a new record in RivoCP automatically pushes it to Cloudflare
        $zone = DnsZone::withoutGlobalScopes()->where('origin', 'le-wi.xyz.')->firstOrFail();
        $created = DnsRecord::create([
            'server_id' => 1,
            'zone' => $zone->id,
            'name' => 'app.le-wi.xyz.',
            'type' => 'A',
            'data' => '51.89.45.231',
            'ttl' => 3600,
            'active' => 'Y',
        ]);

        $this->assertSame(
            'rec-3-new',
            DB::table('rivo_dns_record_meta')->where('record_id', $created->id)->value('external_record_id')
        );

        // Deleting the record automatically deletes it from Cloudflare and cleans up meta
        $created->delete();
        $this->assertNull(DB::table('rivo_dns_record_meta')->where('record_id', $created->id)->first());

        Http::assertSent(fn ($req) => $req->method() === 'POST' && str_ends_with($req->url(), '/zones/cf-zone-1/dns_records'));
        Http::assertSent(fn ($req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/zones/cf-zone-1/dns_records/rec-3-new'));
    }

    public function test_local_bind9_zone_without_cloudflare_binding_makes_zero_external_http_calls(): void
    {
        Http::fake();

        $zone = DnsZone::withoutGlobalScopes()->create([
            'server_id' => 1,
            'origin' => 'local-only.test.',
            'ns' => 'ns1.local-only.test.',
            'mbox' => 'hostmaster.local-only.test.',
            'active' => 'Y',
        ]);

        DnsRecord::create([
            'server_id' => 1,
            'zone' => $zone->id,
            'name' => 'www.local-only.test.',
            'type' => 'A',
            'data' => '192.0.2.10',
            'ttl' => 3600,
            'active' => 'Y',
        ]);

        Http::assertNothingSent();
        $this->assertSame(1, DnsRecord::withoutGlobalScopes()->where('zone', $zone->id)->count());
    }
}
