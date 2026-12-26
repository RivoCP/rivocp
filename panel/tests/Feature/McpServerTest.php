<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RivoCP\Mcp\Models\McpToken;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('rivo_mcp_tokens')) {
            Schema::create('rivo_mcp_tokens', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120);
                $table->string('token_prefix', 24);
                $table->string('token_hash', 64)->unique();
                $table->text('scopes');
                $table->string('created_by', 64)->nullable();
                $table->string('active', 1)->default('y');
                $table->unsignedBigInteger('request_count')->default(0);
                $table->timestamp('last_used_at')->nullable();
                $table->string('last_ip', 45)->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        McpToken::query()->delete();
    }

    public function test_mcp_endpoint_rejects_missing_and_invalid_tokens(): void
    {
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ])->assertStatus(401);

        $this->withToken('rcp_mcp_invalid_token_12345')
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'initialize',
            ])->assertStatus(401);
    }

    public function test_mcp_initialize_tools_list_and_scope_enforcement(): void
    {
        $generated = McpToken::generate('Antigravity RO', ['read'], 'admin');
        $plain = $generated['plain_token'];

        // Never stored in plaintext
        $this->assertNotEquals($plain, $generated['model']->token_hash);

        // 1. initialize
        $this->withToken($plain)
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'initialize',
            ])
            ->assertOk()
            ->assertJsonPath('result.protocolVersion', '2025-03-26')
            ->assertJsonPath('result.serverInfo.name', 'rivocp');

        // 2. notifications/initialized -> 202 Accepted
        $this->withToken($plain)
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'method' => 'notifications/initialized',
            ])
            ->assertStatus(202);

        // 3. tools/list filters out write-only mail tool when only 'read' scope is granted
        $listResp = $this->withToken($plain)
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'id' => 2,
                'method' => 'tools/list',
            ])
            ->assertOk();

        $toolNames = collect($listResp->json('result.tools'))->pluck('name')->all();
        $this->assertContains('rivocp_overview', $toolNames);
        $this->assertContains('rivocp_mail_deliverability_audit', $toolNames);
        $this->assertNotContains('rivocp_create_mail_domain', $toolNames);

        // 4. Calling a write tool with read-only token returns isError=true
        $this->withToken($plain)
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'id' => 3,
                'method' => 'tools/call',
                'params' => [
                    'name' => 'rivocp_create_mail_domain',
                    'arguments' => ['domain' => 'example.org'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('result.isError', true);

        // 5. Calling rivocp_overview succeeds and records usage
        $this->withToken($plain)
            ->postJson('/api/mcp', [
                'jsonrpc' => '2.0',
                'id' => 4,
                'method' => 'tools/call',
                'params' => [
                    'name' => 'rivocp_overview',
                    'arguments' => [],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('result.isError', false);

        $generated['model']->refresh();
        $this->assertGreaterThanOrEqual(5, $generated['model']->request_count);
    }
}
