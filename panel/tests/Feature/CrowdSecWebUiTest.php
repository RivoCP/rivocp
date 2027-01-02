<?php

namespace Tests\Feature;

use App\Models\IntegratedService;
use App\Models\RivoUser;
use App\Models\ServerOperation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use RivoCP\CrowdSec\Filament\Pages\CrowdSecWebUiPage;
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

    public function test_admin_can_save_settings_and_queue_local_deploy_and_reject_untrusted_images(): void
    {
        $admin = RivoUser::query()->forceCreate([
            'username' => 'admin_cswui',
            'passwort' => bcrypt('secret'),
            'typ' => 'admin',
            'active' => 1,
        ]);

        $this->actingAs($admin);

        // Save valid external URL & settings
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
        $this->assertSame('y', $svc->enabled);

        // Queue local Docker deployment with allowed fork image
        Livewire::test(CrowdSecWebUiPage::class)
            ->set('deploymentMode', 'local_docker')
            ->set('dockerImage', 'ghcr.io/goover/crowdsec-web-ui:latest')
            ->set('localPort', 8096)
            ->call('deployLocalContainer');

        $op = ServerOperation::query()->where('operation_type', 'crowdsec_webui_install')->first();
        $this->assertNotNull($op);
        $this->assertStringContainsString('ghcr.io/goover/crowdsec-web-ui:latest', (string) $op->payload_json);

        // Reject untrusted image
        Livewire::test(CrowdSecWebUiPage::class)
            ->set('deploymentMode', 'local_docker')
            ->set('dockerImage', 'evil.example/malware:latest')
            ->call('saveSettings');

        $svc->refresh();
        $this->assertNotSame('evil.example/malware:latest', $svc->config_json['docker_image'] ?? null);
    }

    public function test_non_admin_cannot_access_crowdsec_web_ui(): void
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
}
