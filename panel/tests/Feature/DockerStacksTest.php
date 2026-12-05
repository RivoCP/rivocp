<?php

namespace Tests\Feature;

use App\Filament\Resources\DockerStacks\DockerStackResource;
use App\Models\DockerStack;
use App\Models\RivoUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DockerStacksTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('rivo_docker_stacks', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('server_id')->default(1);
            $t->string('stack_name', 64);
            $t->string('domain', 255)->nullable();
            $t->string('proxy_mode', 16)->default('nginx');
            $t->unsignedInteger('internal_port')->default(8080);
            $t->string('git_repo', 255)->nullable();
            $t->string('git_branch', 64)->default('main');
            $t->string('compose_path', 120)->default('compose.yaml');
            $t->text('webhook_secret_encrypted')->nullable();
            $t->text('compose_yaml');
            $t->text('env_vars_encrypted')->nullable();
            $t->string('cpu_limit', 16)->default('1.0');
            $t->string('memory_limit', 16)->default('512m');
            $t->string('ssl_enabled', 1)->default('y');
            $t->string('desired_state', 16)->default('running');
            $t->string('status', 24)->default('pending');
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

    public function test_docker_stack_is_admin_only_encrypts_env_and_records_datalog(): void
    {
        $this->be((new RivoUser())->forceFill(['userid' => 2, 'username' => 'client1', 'typ' => 'user']));
        $this->assertFalse(DockerStackResource::canAccess());

        $this->be((new RivoUser())->forceFill(['userid' => 1, 'username' => 'admin', 'typ' => 'admin']));
        $this->assertTrue(DockerStackResource::canAccess());

        $stack = DockerStack::query()->create([
            'server_id' => 1,
            'stack_name' => 'uptime-kuma',
            'domain' => 'status.drloki.fun',
            'proxy_mode' => 'traefik',
            'internal_port' => 3001,
            'compose_yaml' => "services:\n  app:\n    image: louislam/uptime-kuma:1\n",
        ]);
        $stack->setPlainEnvVars('KUMA_SECRET=supersecret');
        $stack->save();

        $this->assertArrayNotHasKey('env_vars_encrypted', $stack->fresh()->toArray());
        $this->assertSame('KUMA_SECRET=supersecret', $stack->fresh()->getDecryptedEnvVars());
        $this->assertTrue(DB::table('sys_datalog')->where('dbtable', 'rivo_docker_stacks')->exists());

        // GitHub Webhook X-Hub-Signature-256 verification
        $secret = $stack->ensureWebhookSecret();
        $this->assertArrayNotHasKey('webhook_secret_encrypted', $stack->fresh()->toArray());
        $body = json_encode(['ref' => 'refs/heads/main']);
        $sig = 'sha256=' . hash_hmac('sha256', (string) $body, $secret);

        $this->call('POST', '/api/v1/webhooks/github/docker/uptime-kuma', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid',
        ], $body)->assertForbidden();

        $this->call('POST', '/api/v1/webhooks/github/docker/uptime-kuma', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $sig,
        ], $body)->assertOk()->assertJson(['queued' => true, 'stack' => 'uptime-kuma']);
    }
}
