<?php

namespace RivoCP\Mcp\Filament\Pages;

use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;
use RivoCP\Mcp\Models\McpToken;
use RivoCP\Mcp\Services\McpToolRegistry;

class McpServerPage extends Page
{
    protected string $view = 'filament.pages.mcp-server-page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?string $slug = 'mcp-server';

    protected static ?int $navigationSort = 85;

    public string $newTokenName = 'Antigravity';

    /** @var list<string> */
    public array $newTokenScopes = ['read', 'mail', 'dns', 'web', 'ops'];

    public ?string $createdPlainToken = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('MCP Server (AI)', 'MCP Server (AI)');
    }

    public function getTitle(): string
    {
        return RivoLang::label('RivoCP MCP Server (Streamable HTTP)', 'RivoCP MCP Server (Streamable HTTP)');
    }

    public function getEndpointUrlProperty(): string
    {
        return rtrim((string) config('app.url', url('/')), '/') . '/api/mcp';
    }

    public function getMcpConfigSnippetProperty(): string
    {
        $tokenPlaceholder = $this->createdPlainToken ?: '<YOUR_RIVOCP_MCP_TOKEN>';

        return (string) json_encode([
            'mcpServers' => [
                'rivocp' => [
                    'url' => $this->endpointUrl,
                    'headers' => [
                        'Authorization' => 'Bearer ' . $tokenPlaceholder,
                    ],
                ],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function getTokensProperty()
    {
        if (! Schema::hasTable('rivo_mcp_tokens')) {
            return collect();
        }

        return McpToken::query()->orderByDesc('id')->get();
    }

    /**
     * @return list<array{name: string, description: string, scopes: list<string>, inputSchema: array<string, mixed>}>
     */
    public function getToolsProperty(): array
    {
        return app(McpToolRegistry::class)->definitions();
    }

    public function createToken(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        if (! Schema::hasTable('rivo_mcp_tokens')) {
            Notification::make()
                ->title('rivo_mcp_tokens table missing')
                ->danger()
                ->send();

            return;
        }

        $res = McpToken::generate(
            name: trim($this->newTokenName) ?: 'MCP Client',
            scopes: $this->newTokenScopes,
            createdBy: auth()->user()?->username,
        );

        $this->createdPlainToken = $res['plain_token'];
        $this->newTokenName = '';

        Notification::make()
            ->title(RivoLang::label('MCP-Token erstellt', 'MCP Token Created'))
            ->body(RivoLang::label(
                'Kopiere den Token jetzt — er wird aus Sicherheitsgründen nur einmal im Klartext angezeigt.',
                'Copy the token now — for security, it is only shown once in plaintext.'
            ))
            ->success()
            ->send();
    }

    public function toggleToken(int $id): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $token = McpToken::query()->find($id);
        if (! $token) {
            return;
        }

        $token->active = $token->active === 'y' ? 'n' : 'y';
        $token->save();

        Notification::make()
            ->title($token->active === 'y'
                ? RivoLang::label('Token aktiviert', 'Token enabled')
                : RivoLang::label('Token deaktiviert', 'Token disabled'))
            ->info()
            ->send();
    }

    public function revokeToken(int $id): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        McpToken::query()->where('id', $id)->delete();

        Notification::make()
            ->title(RivoLang::label('MCP-Token widerrufen', 'MCP Token Revoked'))
            ->success()
            ->send();
    }
}
