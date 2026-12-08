<?php

namespace Tests\Feature;

use App\Services\ModuleRegistry;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RivoCP\GitHub\GitHubModule;
use RivoCP\GitHub\Services\GitHubApiClient;
use RivoCP\GitHub\Services\GitHubWebhookProcessor;
use Tests\TestCase;

class GitHubModuleTest extends TestCase
{
    public function test_github_module_is_registered_in_module_registry(): void
    {
        $ids = app(ModuleRegistry::class)->enabled()->map(static fn ($m) => $m->id())->values()->all();
        $this->assertContains('github', $ids);

        $mod = new GitHubModule();
        $this->assertSame('github', $mod->id());
        $this->assertFileExists((string) $mod->apiRoutesPath());
    }

    public function test_github_api_client_verifies_token_lists_repos_and_registers_webhook(): void
    {
        Http::fake([
            'https://api.github.com/user' => Http::response(['login' => 'rivocp-bot', 'name' => 'RivoCP Bot'], 200),
            'https://api.github.com/user/repos*' => Http::response([
                ['full_name' => 'RivoCP/demo-app', 'default_branch' => 'main', 'private' => true, 'html_url' => 'https://github.com/RivoCP/demo-app'],
            ], 200),
            'https://api.github.com/repos/RivoCP/demo-app/hooks' => Http::response(['id' => 987654], 201),
            'https://api.github.com/repos/RivoCP/demo-app/keys' => Http::response(['id' => 54321], 201),
        ]);

        $client = new GitHubApiClient();

        $user = $client->verifyToken('github_pat_fake_token');
        $this->assertTrue($user['ok']);
        $this->assertSame('rivocp-bot', $user['login']);

        $repos = $client->listRepositories('github_pat_fake_token');
        $this->assertCount(1, $repos);
        $this->assertSame('RivoCP/demo-app', $repos[0]['full_name']);

        $hook = $client->registerWebhook('github_pat_fake_token', 'RivoCP/demo-app', 'https://panel.example.com/api/v1/github/webhooks/1', 'supersecret');
        $this->assertTrue($hook['ok']);
        $this->assertSame(987654, $hook['hook_id']);

        $kp = $client->generateSshDeployKeyPair('rivocp-test');
        $this->assertStringStartsWith('ssh-rsa ', $kp['public']);
        $this->assertStringContainsString('PRIVATE KEY', $kp['private']);

        $keyRes = $client->registerDeployKey('github_pat_fake_token', 'RivoCP/demo-app', 'RivoCP Deploy', $kp['public']);
        $this->assertTrue($keyRes['ok']);
        $this->assertSame(54321, $keyRes['key_id']);
    }

    public function test_github_webhook_processor_enforces_hmac_branch_filter_and_logs_deliveries(): void
    {
        if (! Schema::hasTable('rivo_github_deployments')) {
            Schema::create('rivo_github_deployments', function ($table): void {
                $table->id();
                $table->unsignedBigInteger('connection_id')->nullable();
                $table->unsignedInteger('server_id')->default(1);
                $table->string('target_type')->default('website');
                $table->unsignedInteger('target_id')->default(1);
                $table->string('target_label')->default('example.com');
                $table->string('repo_full_name');
                $table->string('branch')->default('main');
                $table->string('deploy_path')->default('');
                $table->string('build_command')->default('');
                $table->text('webhook_secret_encrypted');
                $table->unsignedBigInteger('github_hook_id')->nullable();
                $table->text('deploy_key_public')->nullable();
                $table->text('deploy_key_private_encrypted')->nullable();
                $table->string('last_commit_sha')->default('');
                $table->string('last_commit_message')->default('');
                $table->string('last_status')->default('idle');
                $table->timestamp('last_deployed_at')->nullable();
                $table->string('active', 1)->default('y');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('rivo_github_webhook_deliveries')) {
            Schema::create('rivo_github_webhook_deliveries', function ($table): void {
                $table->id();
                $table->unsignedBigInteger('deployment_id')->nullable();
                $table->string('delivery_id')->default('');
                $table->string('event_name')->default('push');
                $table->string('repo_full_name')->default('');
                $table->string('branch')->default('');
                $table->string('commit_sha')->default('');
                $table->string('status')->default('queued');
                $table->string('message')->default('');
                $table->timestamp('created_at')->nullable();
            });
        }

        $secret = 'top-secret-webhook-key';
        $depId = DB::table('rivo_github_deployments')->insertGetId([
            'server_id' => 1,
            'target_type' => 'website',
            'target_id' => 1,
            'target_label' => 'example.com',
            'repo_full_name' => 'RivoCP/demo-site',
            'branch' => 'main',
            'webhook_secret_encrypted' => Crypt::encryptString($secret),
            'active' => 'y',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $processor = new GitHubWebhookProcessor();
        $body = json_encode(['ref' => 'refs/heads/main', 'after' => 'abc1234567890', 'head_commit' => ['message' => 'Release v1']]);

        // 1. Invalid signature -> 403
        $bad = $processor->handleDeploymentWebhook($depId, $body, 'sha256=deadbeef', 'push', 'deliv-1');
        $this->assertSame(403, $bad['http_status']);

        // 2. Wrong branch -> 200 ignored
        $devBody = json_encode(['ref' => 'refs/heads/dev', 'after' => 'def999']);
        $devSig = 'sha256=' . hash_hmac('sha256', $devBody, $secret);
        $ignored = $processor->handleDeploymentWebhook($depId, $devBody, $devSig, 'push', 'deliv-2');
        $this->assertSame(200, $ignored['http_status']);
        $this->assertTrue((bool) ($ignored['body']['ignored'] ?? false));

        // 3. Valid signature & matching branch -> 200 queued
        $validSig = 'sha256=' . hash_hmac('sha256', $body, $secret);
        $ok = $processor->handleDeploymentWebhook($depId, $body, $validSig, 'push', 'deliv-3');
        $this->assertSame(200, $ok['http_status']);
        $this->assertTrue((bool) ($ok['body']['queued'] ?? false));
        $this->assertSame(3, DB::table('rivo_github_webhook_deliveries')->where('deployment_id', $depId)->count());
    }
}
