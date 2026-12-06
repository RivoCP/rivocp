<?php

namespace App\Filament\Resources\WebDomains\Pages;

use App\Filament\Resources\WebDomains\WebDomainResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Schema;
use RivoCP\Web\Models\WebSiteProfile;

class EditWebDomain extends EditRecord
{
    protected static string $resource = WebDomainResource::class;

    /** @var array<string, mixed> */
    protected array $profilePayload = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $profile = Schema::hasTable('rivo_web_site_profiles')
            ? WebSiteProfile::query()->where('web_domain_id', (int) $this->record->domain_id)->first()
            : null;

        $mode = (string) ($profile?->stack_mode ?: 'nginx_apache_hybrid');
        $data['profile_stack_mode'] = in_array($mode, ['nginx_apache_hybrid', 'nginx_app_proxy'], true) ? $mode : 'nginx_apache_hybrid';
        $data['profile_backend_port'] = $profile?->backend_port ?: null;
        $data['profile_http3_quic'] = ($profile?->http3_quic_enabled ?? 'n') === 'y';
        $data['profile_static_cache'] = ($profile?->static_cache_enabled ?? 'n') === 'y';
        $data['profile_modsecurity'] = ($profile?->modsecurity_enabled ?? 'n') === 'y';
        $data['profile_force_http11'] = ($profile?->force_http11 ?? 'n') === 'y';

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->profilePayload = [
            'stack_mode' => (string) ($data['profile_stack_mode'] ?? 'nginx_apache_hybrid'),
            'backend_port' => ! empty($data['profile_backend_port']) ? (int) $data['profile_backend_port'] : null,
            'http3_quic_enabled' => ! empty($data['profile_http3_quic']) ? 'y' : 'n',
            'static_cache_enabled' => ! empty($data['profile_static_cache']) ? 'y' : 'n',
            'modsecurity_enabled' => ! empty($data['profile_modsecurity']) ? 'y' : 'n',
            'force_http11' => ! empty($data['profile_force_http11']) ? 'y' : 'n',
        ];

        unset(
            $data['profile_stack_mode'],
            $data['profile_backend_port'],
            $data['profile_http3_quic'],
            $data['profile_static_cache'],
            $data['profile_modsecurity'],
            $data['profile_force_http11'],
        );

        return $data;
    }

    protected function afterSave(): void
    {
        if (! Schema::hasTable('rivo_web_site_profiles') || $this->profilePayload === []) {
            return;
        }

        WebSiteProfile::query()->updateOrCreate(
            ['web_domain_id' => (int) $this->record->domain_id],
            array_merge($this->profilePayload, [
                'server_id' => (int) ($this->record->server_id ?: 1),
            ])
        );
    }
}
