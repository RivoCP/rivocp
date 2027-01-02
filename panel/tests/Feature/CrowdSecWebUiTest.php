<?php

namespace Tests\Feature;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use App\Models\ServerOperation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use RivoCP\CrowdSec\Filament\Pages\CrowdSecWebUiPage;
use RivoCP\CrowdSec\Models\CrowdSecDecision;
use Tests\TestCase;

class CrowdSecWebUiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('sys_user')) {
            Schema::create('sys_user', function (Blueprint $table) {
                $table->increments('userid');
                $table->string('username')->unique();
                $table->string('passwort')->default('');
                $table->string('typ')->default('user');
                $table->integer('active')->default(1);
                $table->integer('client_id')->default(0);
                $table->string('language', 8)->default('en');
            });
        }

        if (! Schema::hasTable('server')) {
            Schema::create('server', function (Blueprint $table) {
                $table->increments('server_id');
                $table->string('server_name')->default('web1.example.com');
                $table->integer('active')->default(1);
            });
        }

        if (! Schema::hasTable('rivo_integrated_services')) {
            Schema::create('rivo_integrated_services', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('server_id')->default(1);
                $table->string('service_key', 64);
                $table->string('base_url', 255)->default('');
                $table->text('sso_secret_encrypted')->nullable();
                $table->string('enabled', 1)->default('n');
                $table->string('embed_in_panel', 1)->default('y');
                $table->text('config_json')->nullable();
            });
        }

        if (! Schema::hasTable('rivo_crowdsec_nodes')) {
            Schema::create('rivo_crowdsec_nodes', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('server_id')->default(1);
                $table->string('lapi_url', 255)->default('http://127.0.0.1:8085');
                $table->text('api_key_encrypted')->nullable();
                $table->string('bouncer_type', 32)->default('nftables');
                $table->text('collections')->nullable();
                $table->string('active', 1)->default('y');
                $table->string('last_checked_at', 32)->nullable();
                $table->string('last_status', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rivo_crowdsec_decisions')) {
            Schema::create('rivo_crowdsec_decisions', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('server_id')->default(1);
                $table->string('scope', 32)->default('Ip');
                $table->string('value', 128);
                $table->string('decision_type', 32)->default('ban');
                $table->string('duration', 32)->default('24h');
                $table->string('origin', 64)->default('rivocp');
                $table->string('reason', 255)->nullable();
                $table->string('active', 1)->default('y');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rivo_crowdsec_allowlists')) {
            Schema::create('rivo_crowdsec_allowlists', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('server_id')->default(1);
                $table->string('cidr', 128);
                $table->string('reason', 255)->nullable();
                $table->string('active', 1)->default('y');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rivo_server_operations')) {
            Schema::create('rivo_server_operations', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('server_id')->default(1);
                $table->string('operation_type', 64);
                $table->text('payload_json')->nullable();
                $table->string('status', 32)->default('pending');
                $table->integer('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sys_datalog')) {
            Schema::create('sys_datalog', function (Blueprint $table) {
                $table->increments('datalog_id');
                $table->integer('server_id')->default(1);
                $table->string('dbtable', 64);
                $table->string('dbidx', 64);
                $table->string('action', 1);
                $table->integer('tstamp')->default(0);
                $table->string('user', 64)->default('admin');
                $table->longText('data')->nullable();
                $table->string('status', 32)->default('pending');
                $table->text('error')->nullable();
                $table->string('session_id', 128)->nullable();
            });
        }
    }

    public function test_native_dashboard_manual_ban_inspector_and_docker_guard(): void
    {
        $admin = RivoUser::query()->forceCreate([
            'username' => 'admin_cswui',
            'passwort' => bcrypt('secret'),
            'typ' => 'admin',
            'active' => 1,
        ]);

        $this->actingAs($admin);
        \Illuminate\Support\Facades\Http::fake([
            'http://198.51.100.99:8095/*' => \Illuminate\Support\Facades\Http::response(['status' => 'ok'], 200),
        ]);

        // 1. Add manual permanent ban (3650d) & verify IP Inspector finds it
        Livewire::test(CrowdSecWebUiPage::class)
            ->set('banScope', 'Ip')
            ->set('banValue', '203.0.113.55')
            ->set('banDuration', '3650d')
            ->set('banReason', 'manual/test-ban')
            ->call('addManualBan')
            ->call('runIpInspect', '203.0.113.55')
            ->assertSet('workspaceTab', 'inspector')
            ->assertSet('inspectResult.ip', '203.0.113.55');

        $decision = CrowdSecDecision::query()->where('value', '203.0.113.55')->first();
        $this->assertNotNull($decision);
        $this->assertSame('3650d', $decision->duration);

        // 2. When Docker is not installed, local_docker deployment is strictly blocked
        Livewire::test(CrowdSecWebUiPage::class)
            ->set('dockerAvailable', false)
            ->set('deploymentMode', 'local_docker')
            ->call('deployLocalContainer');

        $this->assertSame(0, ServerOperation::query()->where('operation_type', 'crowdsec_webui_install')->count());

        // 3. Save external URL & settings cleanly
        Livewire::test(CrowdSecWebUiPage::class)
            ->set('deploymentMode', 'external')
            ->set('baseUrl', 'https://crowdsec.example.com/')
            ->set('enabled', true)
            ->set('embedInPanel', true)
            ->call('saveSettings')
            ->assertSet('isConfigured', true)
            ->assertSet('baseUrl', 'https://crowdsec.example.com');

        $svc = IntegratedService::forService('crowdsec_web_ui');
        $this->assertNotNull($svc);
        $this->assertSame('https://crowdsec.example.com', $svc->base_url);
    }

    public function test_non_admin_cannot_access_crowdsec_dashboard(): void
    {
        $user = RivoUser::query()->forceCreate([
            'username' => 'client_cswui',
            'passwort' => bcrypt('secret'),
            'typ' => 'user',
            'active' => 1,
        ]);

        $this->actingAs($user);
        $this->assertFalse(CrowdSecWebUiPage::canAccess());
    }

    public function test_external_crowdsec_node_agent_auto_enrollment_and_approval(): void
    {
        $admin = RivoUser::query()->forceCreate([
            'username' => 'admin_enroll',
            'passwort' => bcrypt('secret'),
            'typ' => 'admin',
            'active' => 1,
        ]);

        $this->actingAs($admin);
        \Illuminate\Support\Facades\Http::fake([
            'http://198.51.100.99:8095/*' => \Illuminate\Support\Facades\Http::response(['status' => 'ok'], 200),
        ]);

        // 1. Admin generates a short-lived enrollment token & 1-line installer with ALLOWED_IP
        $lw = Livewire::test(CrowdSecWebUiPage::class)
            ->set('agentAllowedIp', '203.0.113.10,198.51.100.20')
            ->call('generateEnrollmentToken');

        $token = (string) $lw->get('generatedEnrollToken');
        $cmd = (string) $lw->get('generatedInstallCommand');
        $this->assertStringStartsWith('cswui_enroll_', $token);
        $this->assertStringContainsString('ALLOWED_IP="203.0.113.10,198.51.100.20"', $cmd);

        // 2. External host calls POST /api/v1/crowdsec/api/agents/enroll with Bearer token
        $resp = $this->withToken($token)->postJson('/api/v1/crowdsec/api/agents/enroll', [
            'hostname' => 'proxmox.example.com',
            'agentUrl' => 'http://198.51.100.99:8095',
            'agentToken' => 'secret_agent_token_12345',
            'remoteIp' => '198.51.100.99',
            'os' => 'linux',
            'arch' => 'amd64',
            'crowdsecVersion' => 'v1.6.4',
        ]);
        $resp->assertStatus(202)->assertJsonPath('status', 'pending_approval');
        $reqId = (string) $resp->json('id');

        // 3. Admin approves pending enrollment -> promoted to external_servers
        $lw->call('pollPendingEnrollments')
            ->assertCount('pendingEnrollments', 1)
            ->call('approveEnrollment', $reqId)
            ->assertCount('pendingEnrollments', 0);

        $svc = IntegratedService::forService('crowdsec_web_ui');
        $externals = $svc->config_json['external_servers'] ?? [];
        $this->assertCount(1, $externals);
        $this->assertSame('proxmox.example.com', $externals[0]['name']);
    }

    public function test_abuseipdb_v2_check_and_report_integration(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            'https://api.abuseipdb.com/api/v2/check*' => \Illuminate\Support\Facades\Http::response([
                'data' => [
                    'ipAddress' => '203.0.113.77',
                    'abuseConfidenceScore' => 92,
                    'totalReports' => 48,
                    'numDistinctUsers' => 19,
                    'isp' => 'Example Hosting',
                    'countryCode' => 'US',
                ],
            ], 200),
            'https://api.abuseipdb.com/api/v2/report' => \Illuminate\Support\Facades\Http::response([
                'data' => ['ipAddress' => '203.0.113.77', 'abuseConfidenceScore' => 95],
            ], 200),
        ]);

        $svc = new \RivoCP\CrowdSec\Services\CrowdSecAbuseIpdbService();
        $check = $svc->check('203.0.113.77', 'test-abuse-key');
        $this->assertNotNull($check);
        $this->assertSame(92, $check['abuseConfidenceScore']);

        $report = $svc->report('203.0.113.77', 'test-abuse-key', 'crowdsecurity/ssh-bf');
        $this->assertTrue($report['ok']);
        $this->assertSame(95, $report['score']);
        $this->assertSame('18,22', \RivoCP\CrowdSec\Services\CrowdSecAbuseIpdbService::mapScenarioToCategories('crowdsecurity/ssh-bf'));
        $this->assertSame('11,18', \RivoCP\CrowdSec\Services\CrowdSecAbuseIpdbService::mapScenarioToCategories('crowdsecurity/postfix-spam'));
    }

    public function test_node_agent_client_audit_and_hub_marketplace_operations(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            'http://agent.test:8095/api/v1/audit' => \Illuminate\Support\Facades\Http::response([
                'hostname' => 'pelican.goover.dev',
                'detected_services' => ['nginx', 'sshd'],
                'detected_docker' => ['wings'],
                'installed_count' => 2,
                'missing_count' => 1,
                'recommendations' => [
                    ['type' => 'collection', 'name' => 'crowdsecurity/nginx', 'reason' => 'NGINX running', 'severity' => 'high', 'installed' => false, 'detected' => 'nginx'],
                ],
            ], 200),
            'http://agent.test:8095/api/v1/hub*' => \Illuminate\Support\Facades\Http::response([
                'collections' => [
                    ['name' => 'crowdsecurity/nginx', 'status' => 'enabled', 'description' => 'NGINX support', 'version' => '0.2'],
                    ['name' => 'crowdsecurity/wordpress', 'status' => 'available', 'description' => 'WordPress protection', 'version' => '0.4'],
                ],
            ], 200),
            'http://agent.test:8095/api/v1/hub/install' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'output' => 'Installed'], 200),
        ]);

        $client = new \RivoCP\CrowdSec\Services\CrowdSecNodeAgentClient();
        $audit = $client->audit('http://agent.test:8095', 'secret-token');
        $this->assertNotNull($audit);
        $this->assertSame('pelican.goover.dev', $audit['hostname']);
        $this->assertSame(1, $audit['missing_count']);

        $hub = $client->hubList('http://agent.test:8095', 'secret-token', true);
        $this->assertCount(2, $hub['collections']);

        $install = $client->hubInstall('http://agent.test:8095', 'secret-token', 'collections', 'crowdsecurity/wordpress');
        $this->assertTrue($install['ok']);
    }
}
