<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DockerStack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Verifies GitHub X-Hub-Signature-256 webhooks and triggers zero-touch Docker Stack redeploys.
 */
class GitHubWebhookController extends Controller
{
    public function triggerDockerStack(Request $request, string $stackName): JsonResponse
    {
        $stack = DockerStack::query()->where('stack_name', $stackName)->first();
        if (! $stack) {
            return response()->json(['message' => 'Stack not found.'], 404);
        }

        $secret = $stack->getDecryptedWebhookSecret();
        $sigHeader = (string) $request->header('X-Hub-Signature-256', '');
        $rawBody = (string) $request->getContent();

        if ($secret === '' || ! str_starts_with($sigHeader, 'sha256=')) {
            return response()->json(['message' => 'Invalid webhook signature.'], 403);
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
        if (! hash_equals($expected, $sigHeader)) {
            return response()->json(['message' => 'Signature mismatch.'], 403);
        }

        $payload = json_decode($rawBody, true);
        $ref = is_array($payload) ? (string) ($payload['ref'] ?? '') : '';
        $expectedRef = 'refs/heads/' . ($stack->git_branch ?: 'main');
        if ($ref !== '' && $ref !== $expectedRef) {
            return response()->json(['ignored' => true, 'reason' => "Branch mismatch ({$ref})"]);
        }

        $stack->desired_state = 'running';
        $stack->status = 'pending';
        $stack->save();

        return response()->json([
            'queued' => true,
            'stack' => $stack->stack_name,
            'branch' => $stack->git_branch ?: 'main',
        ]);
    }
}
