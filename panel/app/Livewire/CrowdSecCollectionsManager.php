<?php

namespace App\Livewire;

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\CrowdSec\Models\CrowdSecNode;
use RivoCP\CrowdSec\Services\CrowdSecHubCatalogService;

class CrowdSecCollectionsManager extends Component
{
    public int $serverId = 1;

    public string $search = '';

    /** @var array<int, string> */
    public array $activeCollections = [];

    public function mount(int $serverId = 1): void
    {
        $this->serverId = $serverId;
        $this->loadActiveCollections();
    }

    public function loadActiveCollections(): void
    {
        if (! Schema::hasTable('rivo_crowdsec_nodes')) {
            $this->activeCollections = [];
            return;
        }

        $node = CrowdSecNode::query()->where('server_id', $this->serverId)->first();
        $this->activeCollections = $node
            ? $node->collectionList()
            : ['crowdsecurity/linux', 'crowdsecurity/sshd', 'crowdsecurity/nginx', 'crowdsecurity/postfix', 'crowdsecurity/dovecot'];
    }

    public function addCollection(string $name): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $name = trim($name);
        if ($name === '' || in_array($name, $this->activeCollections, true)) {
            return;
        }

        $this->activeCollections[] = $name;
        $this->persist();

        Notification::make()
            ->title("Collection {$name} aktiviert")
            ->success()
            ->send();
    }

    public function removeCollection(string $name): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $this->activeCollections = array_values(array_filter(
            $this->activeCollections,
            fn (string $c): bool => $c !== $name
        ));
        $this->persist();

        Notification::make()
            ->title("Collection {$name} entfernt")
            ->warning()
            ->send();
    }

    public function refreshHub(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        $catalog = app(CrowdSecHubCatalogService::class)->catalog(fresh: true);

        Notification::make()
            ->title('CrowdSec Hub aktualisiert')
            ->body(count($catalog) . ' Collections aus dem offiziellen Hub geladen.')
            ->success()
            ->send();
    }

    private function persist(): void
    {
        if (! Schema::hasTable('rivo_crowdsec_nodes')) {
            return;
        }

        $node = CrowdSecNode::query()->where('server_id', $this->serverId)->first();
        if (! $node) {
            $node = new CrowdSecNode([
                'server_id' => $this->serverId,
                'name' => 'node-' . $this->serverId,
                'role' => 'standalone',
                'lapi_url' => 'http://127.0.0.1:8085',
                'bouncer_type' => 'nftables',
                'active' => 'y',
                'last_status' => 'configured',
            ]);
        }

        $node->collections = implode(', ', array_values(array_unique($this->activeCollections)));
        $node->save();
    }

    public function render()
    {
        $catalog = app(CrowdSecHubCatalogService::class)->catalog();

        $activeCards = [];
        foreach ($this->activeCollections as $name) {
            $meta = $catalog[$name] ?? [
                'name' => $name,
                'version' => '',
                'author' => explode('/', $name)[0] ?? '',
                'description' => 'Benutzerdefinierte oder lokale Collection',
                'official' => str_starts_with($name, 'crowdsecurity/'),
            ];
            $activeCards[] = $meta;
        }

        $q = strtolower(trim($this->search));
        $available = [];
        foreach ($catalog as $name => $meta) {
            if (in_array($name, $this->activeCollections, true)) {
                continue;
            }
            if ($q !== '') {
                $haystack = strtolower($name . ' ' . $meta['description'] . ' ' . $meta['author']);
                if (! str_contains($haystack, $q)) {
                    continue;
                }
            }
            $available[] = $meta;
            if (count($available) >= ($q === '' ? 9 : 18)) {
                break;
            }
        }

        return view('livewire.crowdsec-collections-manager', [
            'activeCards' => $activeCards,
            'availableCards' => $available,
            'totalCatalogCount' => count($catalog),
        ]);
    }
}
