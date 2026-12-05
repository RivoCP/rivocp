<?php

namespace App\Filament\Pages;

use App\Models\IntegratedService;
use App\Services\IntegratedServiceSso;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class IntegratedServicesPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static ?int $navigationSort = 65;

    protected string $view = 'filament.pages.integrated-services';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::nav('system', 'System', 'System');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('SnappyMail & Beszel SSO', 'SnappyMail & Beszel SSO');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Integrierte Dienste (SnappyMail & Beszel SSO)', 'Integrated Services (SnappyMail & Beszel SSO)');
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->typ === 'admin';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $snappy = IntegratedService::forService('snappymail');
        $beszel = IntegratedService::forService('beszel');

        $this->form->fill([
            'snappymail_enabled' => $snappy?->enabled === 'y',
            'snappymail_url' => $snappy?->base_url ?: (rtrim((string) config('app.url'), '/') . '/webmail'),
            'beszel_enabled' => $beszel?->enabled === 'y',
            'beszel_embed' => ($beszel?->embed_in_panel ?? 'y') === 'y',
            'beszel_url' => $beszel?->base_url ?: 'http://127.0.0.1:8090',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('SnappyMail Webmail (SSO)')
                    ->description('1-Klick-Login aus der Mailbox-Übersicht über signierte HMAC-SHA256-Tokens.')
                    ->schema([
                        Toggle::make('snappymail_enabled')->label('SnappyMail SSO aktivieren'),
                        TextInput::make('snappymail_url')
                            ->label('SnappyMail Base-URL')
                            ->url()
                            ->placeholder('https://panel.example.com/webmail')
                            ->required(),
                    ])->columns(2),
                Section::make('Beszel Monitoring Hub (SSO & Panel-Embed)')
                    ->description('Direkt eingebettetes Echtzeit-Monitoring unter Monitor → Beszel (nur Administratoren).')
                    ->schema([
                        Toggle::make('beszel_enabled')->label('Beszel Integration aktivieren'),
                        Toggle::make('beszel_embed')->label('Direkt im RivoCP-Panel einbetten (iframe)'),
                        TextInput::make('beszel_url')
                            ->label('Beszel Hub URL')
                            ->url()
                            ->placeholder('https://monitor.example.com oder http://server:8090')
                            ->required()
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $state = $this->form->getState();

        $snappy = IntegratedService::query()->firstOrNew(['server_id' => 1, 'service_key' => 'snappymail']);
        $snappy->enabled = ! empty($state['snappymail_enabled']) ? 'y' : 'n';
        $snappy->base_url = rtrim((string) ($state['snappymail_url'] ?? ''), '/');
        $snappy->embed_in_panel = 'n';
        if (empty($snappy->sso_secret_encrypted)) {
            $snappy->setPlainSecret(bin2hex(random_bytes(32)));
        }
        $snappy->save();

        $beszel = IntegratedService::query()->firstOrNew(['server_id' => 1, 'service_key' => 'beszel']);
        $beszel->enabled = ! empty($state['beszel_enabled']) ? 'y' : 'n';
        $beszel->embed_in_panel = ! empty($state['beszel_embed']) ? 'y' : 'n';
        $beszel->base_url = rtrim((string) ($state['beszel_url'] ?? ''), '/');
        if (empty($beszel->sso_secret_encrypted)) {
            $beszel->setPlainSecret(bin2hex(random_bytes(32)));
        }
        $beszel->save();

        Notification::make()
            ->title('SnappyMail & Beszel SSO gespeichert')
            ->success()
            ->send();
    }

    public function rotateSecret(string $serviceKey): void
    {
        abort_unless(static::canAccess(), 403);
        $svc = IntegratedService::forService($serviceKey);
        if (! $svc) {
            return;
        }
        app(IntegratedServiceSso::class)->rotateSecret($svc);

        Notification::make()
            ->title("SSO-Secret für {$serviceKey} rotiert")
            ->success()
            ->send();
    }
}
