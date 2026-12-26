<?php

namespace RivoCP\Mcp\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use RivoCP\Mcp\Models\McpToken;
use RivoCP\Mcp\Services\McpToolRegistry;

/**
 * Streamable HTTP Model Context Protocol (MCP 2025-03-26) JSON-RPC 2.0 endpoint (`/api/mcp`).
 * Authenticated via scoped Bearer tokens stored as SHA-256 hashes in `rivo_mcp_tokens`.
 */
class McpController extends Controller
{
    public const PROTOCOL_VERSION = '2025-03-26';

    public function handle(Request $request, McpToolRegistry $registry): JsonResponse|Response
    {
        if (! Schema::hasTable('rivo_mcp_tokens')) {
            return $this->jsonRpcError(null, -32000, 'MCP token table not initialized (run 0026_mcp_server.sql).', 503);
        }

        $token = McpToken::verifyBearer($request->bearerToken());
        if (! $token) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => [
                    'code' => -32001,
                    'message' => 'Unauthorized: invalid or missing RivoCP MCP Bearer token.',
                ],
            ], 401);
        }

        $token->recordUsage($request->ip());

        if ($request->isMethod('delete')) {
            return response()->noContent();
        }

        if ($request->isMethod('get')) {
            return response()->json([
                'server' => 'rivocp-mcp',
                'protocolVersion' => self::PROTOCOL_VERSION,
                'transport' => 'streamable-http',
                'token_prefix' => $token->token_prefix,
                'scopes' => $token->scopes,
            ]);
        }

        $payload = $request->json()->all();
        if (! is_array($payload) || empty($payload['method'])) {
            return $this->jsonRpcError(null, -32600, 'Invalid JSON-RPC 2.0 request.', 400);
        }

        $id = $payload['id'] ?? null;
        $method = (string) $payload['method'];
        $params = is_array($payload['params'] ?? null) ? $payload['params'] : [];

        // Notifications (no id) return 202 Accepted per MCP Streamable HTTP spec
        if (str_starts_with($method, 'notifications/')) {
            return response('', 202);
        }

        return match ($method) {
            'initialize' => $this->jsonRpcResult($id, [
                'protocolVersion' => self::PROTOCOL_VERSION,
                'capabilities' => [
                    'tools' => ['listChanged' => false],
                ],
                'serverInfo' => [
                    'name' => 'rivocp',
                    'version' => '0.0.3',
                ],
            ]),
            'ping' => $this->jsonRpcResult($id, (object) []),
            'tools/list' => $this->handleToolsList($id, $token, $registry),
            'tools/call' => $this->handleToolsCall($id, $params, $token, $registry),
            default => $this->jsonRpcError($id, -32601, "Method not found: {$method}", 200),
        };
    }

    private function handleToolsList(mixed $id, McpToken $token, McpToolRegistry $registry): JsonResponse
    {
        $tools = [];
        foreach ($registry->definitions() as $def) {
            if (! $token->hasAnyScope($def['scopes'])) {
                continue;
            }
            $tools[] = [
                'name' => $def['name'],
                'description' => $def['description'],
                'inputSchema' => $def['inputSchema'],
            ];
        }

        return $this->jsonRpcResult($id, ['tools' => $tools]);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function handleToolsCall(mixed $id, array $params, McpToken $token, McpToolRegistry $registry): JsonResponse
    {
        $toolName = trim((string) ($params['name'] ?? ''));
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        $def = $registry->find($toolName);
        if (! $def) {
            return $this->jsonRpcError($id, -32602, "Unknown tool: {$toolName}", 200);
        }

        if (! $token->hasAnyScope($def['scopes'])) {
            return $this->jsonRpcResult($id, [
                'isError' => true,
                'content' => [[
                    'type' => 'text',
                    'text' => 'Forbidden: token lacks required scope (' . implode(' or ', $def['scopes']) . ') for tool ' . $toolName . '.',
                ]],
            ]);
        }

        try {
            $result = $registry->execute($toolName, $args);

            return $this->jsonRpcResult($id, [
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                ]],
                'isError' => false,
            ]);
        } catch (\Throwable $e) {
            return $this->jsonRpcResult($id, [
                'isError' => true,
                'content' => [[
                    'type' => 'text',
                    'text' => 'Tool error: ' . $e->getMessage(),
                ]],
            ]);
        }
    }

    private function jsonRpcResult(mixed $id, mixed $result): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ], 200, ['Content-Type' => 'application/json']);
    }

    private function jsonRpcError(mixed $id, int $code, string $message, int $httpStatus): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $httpStatus, ['Content-Type' => 'application/json']);
    }
}
