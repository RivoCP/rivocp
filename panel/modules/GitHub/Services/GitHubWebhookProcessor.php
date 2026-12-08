<?php

namespace RivoCP\GitHub\Services;

use App\Models\DockerStack;
use App\Services\DatalogService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Verifies GitHub X-Hub-Signature-256 webhooks, logs audit deliveries,
 * and triggers Docker Stack or Website Git auto-deployments via rivocpd.
 */
class GitHubWebhookProcessor
{
    /**
     * @return array{http_status: int, body: array<string, mixed>}
     */
    public function handleDeploymentWebhook(int $deploymentId, string $rawBody, string $signatureHeader, string $eventName = 'push', string $deliveryId = ''): array
    {
        if (! Schema::hasTable('rivo_github_deployments')) {
            return ['http_status' => 404, 'body' => ['message' => 'GitHub module not migrated.']];
        }

        $dep = DB::table('rivo_github_deployments')->where('id', $deploymentId)->first();
        if (! $dep || ($dep->active ?? 'n') !== 'y') {
            return ['http_status' => 404, 'body' => ['message' => 'Deployment binding not found.']];
        }

        try {
            $secret = Crypt::decryptString((string) $dep->webhook_secret_encrypted);
        } catch (\Throwable) {
            $secret = '';
        }

        if ($secret === '' || ! str_starts_with($signatureHeader, 'sha256=')) {
            $this->recordDelivery($deploymentId, $deliveryId, $eventName, (string) $dep->repo_full_name, '', '', 'rejected', 'Missing or invalid signature header');

            return ['http_status' => 403, 'body' => ['message' => 'Invalid webhook signature.']];
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
        if (! hash_equals($expected, $signatureHeader)) {
            $this->recordDelivery($deploymentId, $deliveryId, $eventName, (string) $dep->repo_full_name, '', '', 'rejected', 'HMAC-SHA256 signature mismatch');

            return ['http_status' => 403, 'body' => ['message' => 'Signature mismatch.']];
        }

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];

        if ($eventName === 'ping') {
            $this->recordDelivery($deploymentId, $deliveryId, 'ping', (string) $dep->repo_full_name, (string) $dep->branch, '', 'ok', 'GitHub ping verified');

            return ['http_status' => 200, 'body' => ['ok' => true, 'event' => 'ping']];
        }

        $ref = (string) ($payload['ref'] ?? '');
        $branch = str_starts_with($ref, 'refs/heads/') ? substr($ref, 11) : $ref;
        $expectedBranch = (string) ($dep->branch ?: 'main');
        $commitSha = substr((string) ($payload['after'] ?? ($payload['head_commit']['id'] ?? '')), 0, 40);
        $commitMsg = substr((string) ($payload['head_commit']['message'] ?? ''), 0, 240);

        if ($branch !== '' && $branch !== $expectedBranch) {
            $this->recordDelivery($deploymentId, $deliveryId, $eventName, (string) $dep->repo_full_name, $branch, $commitSha, 'ignored', "Branch mismatch (expected {$expectedBranch})");

            return ['http_status' => 200, 'body' => ['ignored' => true, 'reason' => "Branch mismatch ({$branch})"]];
        }

        $this->queueDeployment($dep, $commitSha, $commitMsg, 'github_webhook');
        $this->recordDelivery($deploymentId, $deliveryId, $eventName, (string) $dep->repo_full_name, $expectedBranch, $commitSha, 'queued', 'Auto-deploy queued for rivocpd');

        return [
            'http_status' => 200,
            'body' => [
                'queued' => true,
                'deployment_id' => $deploymentId,
                'repo' => (string) $dep->repo_full_name,
                'branch' => $expectedBranch,
                'commit' => $commitSha,
            ],
        ];
    }

    public function queueDeployment(object $dep, string $commitSha = '', string $commitMsg = '', string $trigger = 'manual'): void
    {
        if (Schema::hasTable('rivo_github_deployments')) {
            DB::table('rivo_github_deployments')->where('id', (int) $dep->id)->update([
                'last_commit_sha' => $commitSha !== '' ? $commitSha : (string) ($dep->last_commit_sha ?? ''),
                'last_commit_message' => $commitMsg !== '' ? $commitMsg : (string) ($dep->last_commit_message ?? ''),
                'last_status' => 'queued',
                'last_deployed_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($dep->target_type === 'docker_stack' && (int) $dep->target_id > 0) {
            $stack = DockerStack::query()->find((int) $dep->target_id);
            if ($stack) {
                if (Schema::hasTable('rivo_docker_deployments')) {
                    DB::table('rivo_docker_deployments')->insert([
                        'stack_id' => (int) $stack->id,
                        'server_id' => (int) ($stack->server_id ?: 1),
                        'trigger_type' => $trigger,
                        'triggered_by' => 'github',
                        'commit_sha' => $commitSha,
                        'status' => 'queued',
                        'compose_snapshot' => (string) $stack->compose_yaml,
                        'created_at' => now(),
                    ]);
                }
                $stack->update(['desired_state' => 'running', 'status' => 'pending']);

                return;
            }
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_github_deployments',
                action: 'u',
                primaryField: 'id',
                primaryId: (int) $dep->id,
                oldRecord: [],
                newRecord: [
                    'server_id' => (int) ($dep->server_id ?: 1),
                    'operation' => 'git_deploy',
                    'target_type' => (string) $dep->target_type,
                    'target_id' => (int) $dep->target_id,
                    'repo_full_name' => (string) $dep->repo_full_name,
                    'branch' => (string) $dep->branch,
                    'deploy_path' => (string) $dep->deploy_path,
                    'build_command' => (string) $dep->build_command,
                    'commit_sha' => $commitSha,
                ],
                serverId: (int) ($dep->server_id ?: 1),
            );
        }
    }

    public function recordDelivery(?int $deploymentId, string $deliveryId, string $eventName, string $repo, string $branch, string $commitSha, string $status, string $message): void
    {
        if (! Schema::hasTable('rivo_github_webhook_deliveries')) {
            return;
        }

        DB::table('rivo_github_webhook_deliveries')->insert([
            'deployment_id' => $deploymentId,
            'delivery_id' => substr($deliveryId, 0, 128),
            'event_name' => substr($eventName, 0, 64),
            'repo_full_name' => substr($repo, 0, 255),
            'branch' => substr($branch, 0, 128),
            'commit_sha' => substr($commitSha, 0, 64),
            'status' => $status,
            'message' => substr($message, 0, 255),
            'created_at' => now(),
        ]);
    }
}
