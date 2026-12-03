<?php

namespace Tests\Feature;

use App\Models\IspconfigUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Certificates\Services\AcmeShCommandBuilder;
use RivoCP\Dns\Models\DnsProvider;
use Tests\TestCase;

class CloudflareDnsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('sys_datalog', function (Blueprint $table) {
            $table->increments('datalog_id');
            $table->integer('server_id')->default(0);
            $table->string('dbtable', 64);
            $table->string('dbidx', 255);
            $table->char('action', 1);
            $table->integer('tstamp');
            $table->string('user', 64);
            $table->text('data');
            $table->string('status', 16)->default('pending');
            $table->text('error')->nullable();
            $table->string('session_id', 64)->default('');
        });

        Schema::create('sys_user', function (Blueprint $table) {
            $table->increments('userid');
            $table->string('username', 64);
            $table->string('passwort', 255)->default('');
            $table->string('typ', 16)->default('admin');
            $table->integer('active')->default(1);
            $table->integer('client_id')->default(0);
            $table->integer('default_group')->default(1);
            $table->string('groups', 255)->default('1');
            $table->string('language', 8)->default('en');
        });

        Schema::create('dns_soa', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id')->default(1);
            $table->string('origin', 255);
            $table->string('ns', 255);
            $table->string('mbox', 255);
            $table->integer('serial')->default(0);
            $table->integer('refresh')->default(7200);
            $table->integer('retry')->default(540);
            $table->integer('expire')->default(604800);
            $table->integer('minimum')->default(3600);
            $table->integer('ttl')->default(3600);
            $table->char('active', 1)->default('Y');
        });

        Schema::create('dns_rr', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('server_id')->default(1);
            $table->integer('zone');
            $table->string('name', 255);
            $table->string('type', 16);
            $table->string('data', 1024);
            $table->integer('aux')->default(0);
            $table->integer('ttl')->default(3600);
            $table->char('active', 1)->default('Y');
        });

        Schema::create('rivo_dns_providers', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->string('name', 128);
            $table->string('driver', 32)->default('bind9');
            $table->text('api_token_enc')->nullable();
            $table->string('account_id', 128)->nullable();
            $table->string('endpoint_url', 255)->nullable();
            $table->char('default_proxied', 1)->default('n');
            $table->char('active', 1)->default('y');
        });

        Schema::create('rivo_dns_zone_bindings', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sys_userid')->default(1);
            $table->integer('sys_groupid')->default(1);
            $table->string('sys_perm_user', 5)->default('riud');
            $table->string('sys_perm_group', 5)->default('riud');
            $table->string('sys_perm_other', 5)->default('');
            $table->integer('zone_id');
            $table->integer('provider_id');
            $table->string('external_zone_id', 128);
            $table->string('sync_mode', 16)->default('push');
            $table->char('proxied_default', 1)->default('n');
            $table->dateTime('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
        });

        Schema::create('rivo_dns_record_meta', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('record_id');
            $table->integer('provider_id');
            $table->string('external_record_id', 128)->nullable();
            $table->char('proxied', 1)->default('n');
        });
    }

    public function test_cloudflare_provider_import_sync_and_acme_dns01_integration(): void
    {
        Http::fake([
            'https://api.cloudflare.com/client/v4/user/tokens/verify' => Http::response([
                'success' => true,
                'result' => ['status' => 'active'],
            ]),
            'https://api.cloudflare.com/client/v4/zones?per_page=50' => Http::response([
                'success' => true,
                'result' => [
                    ['id' => 'cf-zone-rivocp', 'name' => 'rivocp.com', 'status' => 'active', 'name_servers' => ['ns1.cloudflare.com']],
                ],
            ]),
            'https://api.cloudflare.com/client/v4/zones/cf-zone-rivocp' => Http::response([
                'success' => true,
                'result' => ['id' => 'cf-zone-rivocp', 'name' => 'rivocp.com', 'name_servers' => ['ns1.cloudflare.com']],
            ]),
            'https://api.cloudflare.com/client/v4/zones/cf-zone-rivocp/dns_records?per_page=100' => Http::response([
                'success' => true,
                'result' => [
                    ['id' => 'cf-rec-1', 'type' => 'A', 'name' => 'rivocp.com', 'content' => '192.0.2.50', 'ttl' => 1, 'proxied' => true],
                    ['id' => 'cf-rec-2', 'type' => 'MX', 'name' => 'rivocp.com', 'content' => 'mx1.rivocp.com', 'priority' => 10, 'ttl' => 3600, 'proxied' => false],
                ],
            ]),
            'https://api.cloudflare.com/client/v4/zones/cf-zone-rivocp/dns_records/*' => Http::response([
                'success' => true,
                'result' => ['id' => 'cf-rec-updated'],
            ]),
        ]);

        $admin = new IspconfigUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();

        // 1. Create Cloudflare provider (token encrypted & hidden from JSON)
        $provResp = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/dns/providers', [
                'name' => 'Cloudflare Main',
                'driver' => 'cloudflare',
                'api_token' => 'cf-secret-token-xyz',
                'account_id' => 'acct-123',
                'default_proxied' => 'y',
            ])
            ->assertCreated()
            ->json('data');

        $this->assertArrayNotHasKey('api_token_enc', $provResp);
        $provider = DnsProvider::findOrFail($provResp['id']);
        $this->assertSame('cf-secret-token-xyz', $provider->decryptedToken());

        // 2. Verify token & list remote zones
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/dns/providers/{$provider->id}/verify")
            ->assertOk()
            ->assertJsonPath('data.ok', true);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/dns/providers/{$provider->id}/remote-zones")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'rivocp.com');

        // 3. Import Cloudflare zone + records into RivoCP
        $import = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/dns/providers/{$provider->id}/cloudflare/import", [
                'external_zone_id' => 'cf-zone-rivocp',
                'server_id' => 1,
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame(2, $import['imported_records']);
        $zoneId = $import['zone']['id'];

        // 4. Push/sync zone back to Cloudflare
        $sync = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/dns/zones/{$zoneId}/cloudflare/sync")
            ->assertOk()
            ->json('data');

        $this->assertSame(2, $sync['synced']);
        $this->assertEmpty($sync['errors']);

        // 5. Certificates acme.sh DNS-01 integration uses dns_cf + process env (no token on CLI!)
        $cert = new Certificate([
            'domain' => '*.rivocp.com',
            'acme_provider' => 'letsencrypt',
            'challenge_type' => 'dns-01',
            'key_type' => 'ec-256',
        ]);
        $builder = app(AcmeShCommandBuilder::class);
        $cmd = $builder->issueCommand($cert, $provider);
        $env = $builder->acmeEnv($provider);

        $this->assertStringContainsString('dns_cf', $cmd);
        $this->assertStringNotContainsString('cf-secret-token-xyz', $cmd);
        $this->assertSame('cf-secret-token-xyz', $env['CF_Token']);
        $this->assertSame('acct-123', $env['CF_Account_ID']);

        // 6. OpenAPI 3.1 spec documents all new Cloudflare endpoints
        $spec = $this->get('/docs/api.json')->assertOk()->json();
        $this->assertArrayHasKey('/v1/dns/providers', $spec['paths']);
        $this->assertArrayHasKey('/v1/dns/zones/{zoneId}/cloudflare/sync', $spec['paths']);
        $this->assertArrayHasKey('/v1/dns/providers/{providerId}/cloudflare/import', $spec['paths']);
    }
}
