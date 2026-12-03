<?php

namespace Tests\Feature;

use App\Models\IspconfigUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RivoCP\CrowdSec\Models\CrowdSecNode;
use Tests\TestCase;

class CrowdSecModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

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

        Schema::create('rivo_crowdsec_nodes', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('server_id')->default(1);
            $table->string('name', 128);
            $table->string('role', 32)->default('standalone');
            $table->string('lapi_url', 255)->default('http://127.0.0.1:8080');
            $table->text('bouncer_api_key_enc')->nullable();
            $table->string('bouncer_type', 32)->default('nftables');
            $table->text('collections')->nullable();
            $table->char('console_enrolled', 1)->default('n');
            $table->char('active', 1)->default('y');
            $table->dateTime('last_checked_at')->nullable();
            $table->string('last_status', 255)->nullable();
        });

        Schema::create('rivo_crowdsec_decisions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('server_id')->default(0);
            $table->integer('node_id')->nullable();
            $table->string('scope', 16)->default('Ip');
            $table->string('value', 128);
            $table->string('decision_type', 16)->default('ban');
            $table->string('duration', 16)->default('24h');
            $table->string('reason', 255)->default('manual');
            $table->string('origin', 32)->default('rivocp');
            $table->dateTime('expires_at')->nullable();
            $table->char('active', 1)->default('y');
        });

        Schema::create('rivo_crowdsec_allowlists', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('server_id')->default(0);
            $table->string('cidr', 64);
            $table->string('label', 128)->default('');
            $table->char('active', 1)->default('y');
        });
    }

    public function test_crowdsec_lapi_node_decisions_allowlists_and_openapi(): void
    {
        Http::fake([
            'http://127.0.0.1:8080/v1/decisions?ip=127.0.0.1' => Http::response([], 200),
            'http://127.0.0.1:8080/v1/decisions' => Http::response([
                ['id' => 101, 'origin' => 'crowdsec', 'type' => 'ban', 'scope' => 'Ip', 'value' => '198.51.100.77', 'duration' => '4h'],
            ], 200),
        ]);

        $admin = new IspconfigUser();
        $admin->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();

        // 1. Register CrowdSec LAPI Master (API key encrypted & hidden)
        $nodeResp = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/crowdsec/nodes', [
                'server_id' => 1,
                'name' => 'Cluster LAPI Master',
                'role' => 'lapi_master',
                'lapi_url' => 'http://127.0.0.1:8080',
                'bouncer_api_key' => 'cs-secret-bouncer-key-99',
                'bouncer_type' => 'nftables',
                'collections' => 'crowdsecurity/linux,crowdsecurity/nginx,crowdsecurity/postfix',
            ])
            ->assertCreated()
            ->json('data');

        $this->assertArrayNotHasKey('bouncer_api_key_enc', $nodeResp);
        $node = CrowdSecNode::findOrFail($nodeResp['id']);
        $this->assertSame('cs-secret-bouncer-key-99', $node->decryptedApiKey());

        // 2. Verify LAPI & fetch live decisions
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/crowdsec/nodes/{$node->id}/verify")
            ->assertOk()
            ->assertJsonPath('data.ok', true);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/crowdsec/nodes/{$node->id}/live-decisions")
            ->assertOk()
            ->assertJsonPath('data.0.value', '198.51.100.77');

        // 3. Add global allowlist CIDR & verify it appears in generated allowlist YAML
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/crowdsec/allowlists', [
                'server_id' => 0,
                'cidr' => '203.0.113.5/32',
                'label' => 'Admin VPN',
            ])
            ->assertCreated();

        $setup = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/crowdsec/nodes/{$node->id}/setup")
            ->assertOk()
            ->json('data');

        $this->assertSame('crowdsec-firewall-bouncer-nftables', $setup['bouncer_package']);
        $this->assertStringContainsString('203.0.113.5/32', $setup['allowlist_yaml']);

        // 4. Create & revoke manual ban decision
        $ban = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/crowdsec/decisions', [
                'scope' => 'Ip',
                'value' => '198.51.100.99',
                'decision_type' => 'ban',
                'duration' => '24h',
                'reason' => 'brute-force',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/crowdsec/decisions/{$ban['id']}")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        // 5. OpenAPI 3.1 spec exposes CrowdSec endpoints
        $spec = $this->get('/docs/api.json')->assertOk()->json();
        $this->assertArrayHasKey('/v1/crowdsec/nodes', $spec['paths']);
        $this->assertArrayHasKey('/v1/crowdsec/decisions', $spec['paths']);
        $this->assertArrayHasKey('/v1/crowdsec/allowlists', $spec['paths']);
    }
}
