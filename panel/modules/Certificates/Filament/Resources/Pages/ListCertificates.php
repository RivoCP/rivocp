<?php

namespace RivoCP\Certificates\Filament\Resources\Pages;

use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use RivoCP\Certificates\Filament\Resources\CertificateResource;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Certificates\Services\CertificateDiscoveryService;

class ListCertificates extends ListRecords
{
    protected static string $resource = CertificateResource::class;

    public function mount(): void
    {
        parent::mount();

        // Auto-discover installed server/website TLS certificates on first visit
        if (Certificate::withoutGlobalScopes()->count() === 0) {
            app(CertificateDiscoveryService::class)->syncFromServer();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_from_server')
                ->label(RivoLang::label('Vom Server einlesen', 'Sync from Server'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (): void {
                    $count = app(CertificateDiscoveryService::class)->syncFromServer();
                    Notification::make()
                        ->title(RivoLang::label('TLS-Zertifikate synchronisiert', 'TLS certificates synced'))
                        ->body(RivoLang::label("{$count} Zertifikat(e) vom Server eingelesen.", "Discovered {$count} certificate(s) on server."))
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
