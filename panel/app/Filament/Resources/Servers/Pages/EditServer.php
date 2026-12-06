<?php

namespace App\Filament\Resources\Servers\Pages;

use App\Filament\Resources\Servers\ServerResource;
use App\Support\RivoLang;
use App\Support\ServerConfigIni;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditServer extends EditRecord
{
    protected static string $resource = ServerResource::class;

    public string $originalRawConfig = '';

    public function getTitle(): string|Htmlable
    {
        $name = (string) ($this->record?->server_name ?? 'Server');

        return RivoLang::label("Server konfigurieren: {$name}", "Configure Server: {$name}");
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $raw = (string) ($data['config'] ?? '');
        $this->originalRawConfig = $raw;
        $data['ini'] = ServerConfigIni::toFormState($raw);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $raw = (string) ($data['config'] ?? '');
        $ini = is_array($data['ini'] ?? null) ? $data['ini'] : [];

        // If the admin directly edited the raw INI textarea, keep their raw edits;
        // otherwise losslessly merge the structured tab fields into the original INI.
        if (trim($raw) === trim($this->originalRawConfig)) {
            $data['config'] = ServerConfigIni::merge($this->originalRawConfig, $ini);
        }

        unset($data['ini']);

        return $data;
    }
}
