@php
    $isDe = app()->getLocale() === 'de';
    $tokens = $this->tokens;
    $tools = $this->tools;
    $scopeOptions = \RivoCP\Mcp\Models\McpToken::AVAILABLE_SCOPES;
@endphp

<x-filament-panels::page>
    <div class="mx-auto w-full max-w-6xl space-y-6">
        {{-- Connection & mcp_config.json Card --}}
        <x-filament::section>
            <x-slot name="heading">
                {{ $isDe ? 'Streamable HTTP MCP-Endpunkt (2025-03-26)' : 'Streamable HTTP MCP Endpoint (2025-03-26)' }}
            </x-slot>
            <x-slot name="description">
                {{ $isDe
                    ? 'Verbinde Antigravity, Claude Code oder Cursor direkt mit diesem RivoCP-Server über gescopte Bearer-Tokens.'
                    : 'Connect Antigravity, Claude Code, or Cursor directly to this RivoCP server using scoped Bearer tokens.' }}
            </x-slot>

            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::badge color="success" icon="heroicon-o-signal">Streamable HTTP</x-filament::badge>
                    <x-filament::badge color="gray">{{ count($tools) }} {{ $isDe ? 'Tools aktiv' : 'Tools exposed' }}</x-filament::badge>
                    <x-filament::badge color="info">60 req/min Rate-Limit</x-filament::badge>
                    <code class="rounded-md border border-zinc-200 bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-800 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200">
                        {{ $this->endpointUrl }}
                    </code>
                </div>

                @if($createdPlainToken)
                    <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-4 dark:border-emerald-500/40 dark:bg-emerald-950/40">
                        <p class="text-sm font-semibold text-emerald-900 dark:text-emerald-200">
                            {{ $isDe ? 'Neuer Bearer-Token (wird nur einmal angezeigt!):' : 'New Bearer Token (shown once only!):' }}
                        </p>
                        <pre class="mt-2 overflow-x-auto rounded-md border border-emerald-200 bg-white p-2.5 font-mono text-xs text-zinc-900 select-all dark:border-emerald-500/30 dark:bg-zinc-950 dark:text-zinc-100">{{ $createdPlainToken }}</pre>
                    </div>
                @endif

                <div>
                    <p class="mb-1.5 text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        mcp_config.json
                    </p>
                    <pre class="overflow-x-auto rounded-lg border border-zinc-200 bg-zinc-950 p-3.5 font-mono text-xs text-zinc-100 select-all dark:border-zinc-800">{{ $this->mcpConfigSnippet }}</pre>
                </div>
            </div>
        </x-filament::section>

        {{-- Create New Token --}}
        <x-filament::section>
            <x-slot name="heading">
                {{ $isDe ? 'Neuen MCP API-Token erstellen' : 'Create New MCP API Token' }}
            </x-slot>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="mcp-token-name" class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                            {{ $isDe ? 'Token-Name' : 'Token Name' }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                id="mcp-token-name"
                                type="text"
                                wire:model="newTokenName"
                                placeholder="Antigravity / Claude / Cursor"
                            />
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">
                        {{ $isDe ? 'Berechtigungen (Scopes)' : 'Permissions (Scopes)' }}
                    </p>
                    <div class="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                        @foreach($scopeOptions as $scopeKey => $scopeDesc)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-200 bg-zinc-50/60 p-3 text-sm dark:border-zinc-800 dark:bg-zinc-900/60">
                                <x-filament::input.checkbox
                                    value="{{ $scopeKey }}"
                                    wire:model="newTokenScopes"
                                    class="mt-0.5 shrink-0"
                                />
                                <span>
                                    <strong class="font-mono text-xs uppercase text-zinc-900 dark:text-white">{{ $scopeKey }}</strong>
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $scopeDesc }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end">
                    <x-filament::button icon="heroicon-o-key" wire:click="createToken">
                        {{ $isDe ? 'Bearer-Token generieren' : 'Generate Bearer Token' }}
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        {{-- Active Tokens --}}
        <x-filament::section>
            <x-slot name="heading">
                {{ $isDe ? 'Aktive MCP-Tokens' : 'Active MCP Tokens' }}
            </x-slot>

            @if($tokens->isEmpty())
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ $isDe ? 'Noch keine MCP-Tokens erstellt.' : 'No MCP tokens created yet.' }}
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-zinc-200 text-xs uppercase text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <tr>
                                <th class="py-2 pr-4">Name</th>
                                <th class="py-2 pr-4">Prefix</th>
                                <th class="py-2 pr-4">Scopes</th>
                                <th class="py-2 pr-4">Requests</th>
                                <th class="py-2 pr-4">{{ $isDe ? 'Zuletzt genutzt' : 'Last Used' }}</th>
                                <th class="py-2 text-right">{{ $isDe ? 'Aktionen' : 'Actions' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach($tokens as $tok)
                                <tr>
                                    <td class="py-2.5 pr-4 font-medium text-zinc-900 dark:text-white">
                                        {{ $tok->name }}
                                        @if($tok->active !== 'y')
                                            <x-filament::badge color="warning" size="sm" class="ml-1">Disabled</x-filament::badge>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-4 font-mono text-xs text-zinc-500">{{ $tok->token_prefix }}…</td>
                                    <td class="py-2.5 pr-4">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach((array) $tok->scopes as $sc)
                                                <x-filament::badge color="gray" size="sm">{{ $sc }}</x-filament::badge>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-2.5 pr-4 font-mono text-xs">{{ number_format($tok->request_count) }}</td>
                                    <td class="py-2.5 pr-4 text-xs text-zinc-500">
                                        {{ $tok->last_used_at ? $tok->last_used_at->diffForHumans() . ($tok->last_ip ? " ({$tok->last_ip})" : '') : '—' }}
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <x-filament::button size="xs" color="gray" wire:click="toggleToken({{ $tok->id }})">
                                                {{ $tok->active === 'y' ? ($isDe ? 'Sperren' : 'Disable') : ($isDe ? 'Aktivieren' : 'Enable') }}
                                            </x-filament::button>
                                            <x-filament::button size="xs" color="danger" wire:click="revokeToken({{ $tok->id }})">
                                                {{ $isDe ? 'Widerrufen' : 'Revoke' }}
                                            </x-filament::button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        {{-- Exposed MCP Tools Catalog --}}
        <x-filament::section collapsible collapsed>
            <x-slot name="heading">
                {{ $isDe ? 'Verfügbare MCP-Tools (' . count($tools) . ')' : 'Available MCP Tools (' . count($tools) . ')' }}
            </x-slot>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                @foreach($tools as $tool)
                    <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                        <div class="flex items-center justify-between gap-2">
                            <code class="text-xs font-semibold text-zinc-900 dark:text-white">{{ $tool['name'] }}</code>
                            <div class="flex gap-1">
                                @foreach($tool['scopes'] as $s)
                                    <x-filament::badge color="gray" size="sm">{{ $s }}</x-filament::badge>
                                @endforeach
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $tool['description'] }}</p>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
