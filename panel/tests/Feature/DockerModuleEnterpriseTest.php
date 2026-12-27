<?php

namespace Tests\Feature;

use App\Livewire\DockerStackBackupsManager;
use App\Livewire\DockerStackCronsManager;
use App\Livewire\DockerStackDeploymentsManager;
use App\Models\DockerStack;
use App\Services\ModuleRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use RivoCP\Docker\DockerModule;
use RivoCP\Docker\Services\DockerComposeSecurityChecker;
use RivoCP\Docker\Services\DockerTemplateCatalog;
use Tests\TestCase;

class DockerModuleEnterpriseTest extends TestCase
{
    public function test_docker_module_is_registered_in_module_registry(): void
    {
        $registry = app(ModuleRegistry::class);
        $ids = $registry->enabled()->map(static fn ($m) => $m->id())->values()->all();
        $this->assertContains('docker', $ids);

        $mod = new DockerModule();
        $this->assertSame('docker', $mod->id());
        $this->assertSame('docker', $mod->apiPrefix());
        $this->assertFileExists((string) $mod->apiRoutesPath());
    }

    public function test_template_catalog_generates_unique_secrets_and_avoids_system_ports(): void
    {
        $templates = DockerTemplateCatalog::templates();
        $this->assertGreaterThanOrEqual(14, count($templates));

        // Keycloak must NOT collide with CrowdSec LAPI port 8085
        $kc1 = DockerTemplateCatalog::instantiate('keycloak');
        $kc2 = DockerTemplateCatalog::instantiate('keycloak');

        $this->assertNotNull($kc1);
        $this->assertNotNull($kc2);
        $this->assertNotSame(8085, $kc1['port']);
        $this->assertStringNotContainsString('CHANGE_ME', $kc1['env']);
        $this->assertStringNotContainsString('{{SECRET', $kc1['env']);
        $this->assertStringNotContainsString('{{PORT}}', $kc1['compose']);
        // Every instantiation generates fresh random passwords
        $this->assertNotSame($kc1['env'], $kc2['env']);
    }

    public function test_compose_security_checker_detects_risky_configs_and_extracts_services(): void
    {
        $risky = "services:\n  web:\n    image: nginx\n    privileged: true\n    volumes:\n      - /var/run/docker.sock:/var/run/docker.sock\n    ports:\n      - \"8080:80\"\n  db:\n    image: postgres:17\n";

        $findings = DockerComposeSecurityChecker::analyze($risky, 'nginx');
        $messages = implode(' ', array_column($findings, 'message'));

        $this->assertStringContainsString('privileged: true', $messages);
        $this->assertStringContainsString('docker.sock', $messages);
        $this->assertStringContainsString('127.0.0.1:', $messages);

        $services = DockerComposeSecurityChecker::extractServiceNames($risky);
        $this->assertSame(['web', 'db'], $services);
    }

    public function test_deployments_rollback_crons_and_backups_livewire_components(): void
    {
        if (! Schema::hasTable('sys_datalog')) {
            Schema::create('sys_datalog', function ($table): void {
                $table->increments('datalog_id');
                $table->unsignedInteger('server_id')->default(1);
                $table->string('dbtable');
                $table->string('dbidx');
                $table->string('action', 2);
                $table->unsignedInteger('tstamp');
                $table->string('user');
                $table->longText('data');
                $table->string('status')->default('pending');
                $table->text('error')->nullable();
                $table->string('session_id')->default('');
            });
        }
        if (! Schema::hasTable('rivo_docker_stacks')) {
            Schema::create('rivo_docker_stacks', function ($table): void {
                $table->increments('id');
                $table->unsignedInteger('server_id')->default(1);
                $table->string('stack_name');
                $table->string('domain')->nullable();
                $table->string('proxy_mode')->default('nginx');
                $table->unsignedInteger('internal_port')->default(8120);
                $table->longText('compose_yaml');
                $table->string('desired_state')->default('running');
            });
        }
        if (! Schema::hasTable('rivo_docker_deployments')) {
            Schema::create('rivo_docker_deployments', function ($table): void {
                $table->id();
                $table->unsignedInteger('stack_id');
                $table->unsignedInteger('server_id')->default(1);
                $table->string('trigger_type')->default('manual');
                $table->string('triggered_by')->default('admin');
                $table->string('commit_sha')->default('');
                $table->string('status')->default('queued');
                $table->longText('compose_snapshot')->nullable();
                $table->longText('log_output')->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->timestamp('created_at')->nullable();
                $table->timestamp('finished_at')->nullable();
            });
        }
        if (! Schema::hasTable('rivo_docker_cron_jobs')) {
            Schema::create('rivo_docker_cron_jobs', function ($table): void {
                $table->id();
                $table->unsignedInteger('stack_id');
                $table->unsignedInteger('server_id')->default(1);
                $table->string('name');
                $table->string('service_name')->default('app');
                $table->string('schedule')->default('0 3 * * *');
                $table->string('command');
                $table->string('active', 1)->default('y');
                $table->timestamp('last_run_at')->nullable();
                $table->string('last_status')->default('never');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('rivo_docker_backups')) {
            Schema::create('rivo_docker_backups', function ($table): void {
                $table->id();
                $table->unsignedInteger('stack_id');
                $table->unsignedInteger('server_id')->default(1);
                $table->string('storage_target')->default('local');
                $table->string('s3_bucket')->default('');
                $table->string('s3_endpoint')->default('');
                $table->string('schedule')->default('manual');
                $table->boolean('include_volumes')->default(true);
                $table->string('archive_path')->default('');
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('status')->default('queued');
                $table->timestamp('created_at')->nullable();
            });
        }

        $stack = DockerStack::withoutEvents(fn () => DockerStack::query()->create([
            'server_id' => 1,
            'stack_name' => 'demo-app',
            'compose_yaml' => "services:\n  app:\n    image: nginx:1.26-alpine\n",
            'desired_state' => 'running',
        ]));

        // 1. Deployments & 1-Click Rollback
        $v1Id = DB::table('rivo_docker_deployments')->insertGetId([
            'stack_id' => $stack->id,
            'server_id' => 1,
            'trigger_type' => 'v1',
            'triggered_by' => 'admin',
            'status' => 'completed',
            'compose_snapshot' => "services:\n  app:\n    image: nginx:1.25-alpine\n",
            'created_at' => now(),
        ]);

        $admin = new \App\Models\RivoUser();
        $admin->forceFill(['userid' => 1, 'username' => 'admin', 'typ' => 'admin', 'active' => 1]);
        $this->actingAs($admin);

        Livewire::test(DockerStackDeploymentsManager::class, ['record' => $stack])
            ->call('rollbackTo', $v1Id);

        $this->assertStringContainsString('nginx:1.25-alpine', (string) $stack->fresh()->compose_yaml);

        // 2. Container Cron Jobs
        Livewire::test(DockerStackCronsManager::class, ['record' => $stack])
            ->set('name', 'Nightly Cleanup')
            ->set('service_name', 'app')
            ->set('schedule', '0 3 * * *')
            ->set('command', 'rm -rf /tmp/cache/*')
            ->call('addJob')
            ->assertHasNoErrors();

        $this->assertSame(1, DB::table('rivo_docker_cron_jobs')->where('stack_id', $stack->id)->count());

        // 3. Stack & Volume Backups (Cloudflare R2)
        Livewire::test(DockerStackBackupsManager::class, ['record' => $stack])
            ->set('storage_target', 'r2')
            ->set('s3_bucket', 'rivocp-docker-backups')
            ->set('s3_endpoint', 'https://example.r2.cloudflarestorage.com')
            ->call('triggerBackup')
            ->assertHasNoErrors();

        $this->assertSame(1, DB::table('rivo_docker_backups')->where('stack_id', $stack->id)->where('storage_target', 'r2')->count());
    }
}
