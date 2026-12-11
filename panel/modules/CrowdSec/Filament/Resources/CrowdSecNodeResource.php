<?php

namespace RivoCP\CrowdSec\Filament\Resources;

use App\Services\ModuleRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\CrowdSec\Filament\Resources\Pages\CreateCrowdSecNode;
use RivoCP\CrowdSec\Filament\Resources\Pages\EditCrowdSecNode;
use RivoCP\CrowdSec\Filament\Resources\Pages\ListCrowdSecNodes;
use RivoCP\CrowdSec\Models\CrowdSecNode;
use RivoCP\CrowdSec\Services\CrowdSecLapiClient;

class CrowdSecNodeResource extends Resource
{
    protected static ?string $model = CrowdSecNode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 2;

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return \App\Support\RivoLang::group('security');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('CrowdSec-Node', 'CrowdSec Node');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('CrowdSec-Nodes & Bouncer', 'CrowdSec Nodes & Bouncers');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('CrowdSec-Nodes & Bouncer', 'CrowdSec Nodes & Bouncers');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('CrowdSec LAPI & Multi-Server Node')
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Cluster Server Node')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('crowdsec'))
                        ->default(1)
                        ->required(),
                    TextInput::make('name')
                        ->label('Node Name')
                        ->placeholder('Primary LAPI Master')
                        ->required()
                        ->maxLength(128),
                    Select::make('role')
                        ->label('CrowdSec Role')
                        ->options([
                            'lapi_master' => 'LAPI Master (Cluster Central)',
                            'agent' => 'Log Agent (Reports to LAPI Master)',
                            'standalone' => 'Standalone (Single Server)',
                        ])
                        ->default('standalone')
                        ->required(),
                    Select::make('bouncer_type')
                        ->label('Bouncer Type')
                        ->options([
                            'nftables' => 'NFTables Firewall Bouncer (Recommended)',
                            'ufw' => 'UFW / IPTables Firewall Bouncer',
                            'nginx' => 'NGINX App/WAF Bouncer',
                            'cloudflare' => 'Cloudflare Edge Bouncer',
                            'multi' => 'Multi-Bouncer (NFTables + NGINX + Cloudflare)',
                        ])
                        ->default('nftables')
                        ->required(),
                    TextInput::make('lapi_url')
                        ->label('LAPI Endpoint URL')
                        ->default('http://127.0.0.1:8080')
                        ->url()
                        ->required(),
                    TextInput::make('plain_api_key')
                        ->label('Bouncer API Key (encrypted at rest)')
                        ->password()
                        ->revealable()
                        ->helperText('Generated via `cscli bouncers add rivocp`. Leave blank on edit to keep existing key.'),
                    Textarea::make('collections')
                        ->label('Installed Collections (comma-separated)')
                        ->default('crowdsecurity/linux,crowdsecurity/sshd,crowdsecurity/nginx,crowdsecurity/apache2,crowdsecurity/postfix,crowdsecurity/dovecot,crowdsecurity/http-cve')
                        ->rows(2)
                        ->columnSpanFull(),
                    Toggle::make('console_enrolled')
                        ->label('Enrolled in CrowdSec Console')
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n'),
                    Toggle::make('active')
                        ->label(\App\Support\RivoLang::label('Aktiv', 'Active'))
                        ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                        ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Node')->searchable()->sortable(),
                TextColumn::make('role')->label(\App\Support\RivoLang::label('Rolle', 'Role'))->badge()->color('info'),
                TextColumn::make('bouncer_type')->label('Bouncer')->badge()->color('warning'),
                TextColumn::make('lapi_url')->label('LAPI URL')->limit(30),
                TextColumn::make('last_status')->label('Status')->placeholder('Not verified'),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record) => $record?->active === 'y'),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Verify LAPI')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->action(function (CrowdSecNode $record) {
                        $res = app(CrowdSecLapiClient::class)->verify($record);
                        Notification::make()
                            ->title($res['ok'] ? 'CrowdSec LAPI Online' : 'LAPI Check Failed')
                            ->body($res['message'])
                            ->status($res['ok'] ? 'success' : 'danger')
                            ->send();
                    }),
                Action::make('setup')
                    ->label('Setup & Allowlist')
                    ->icon(Heroicon::OutlinedCommandLine)
                    ->color('info')
                    ->modalHeading('CrowdSec Setup Commands & Allowlist YAML')
                    ->modalSubmitAction(false)
                    ->form(function (CrowdSecNode $record): array {
                        $guide = app(CrowdSecLapiClient::class)->setupGuide($record);

                        return [
                            Textarea::make('cmds')
                                ->label(\App\Support\RivoLang::label('Installations- & Collection-Befehle', 'Install & Collection Commands'))
                                ->default(implode("\n", $guide['install_commands']))
                                ->rows(4)
                                ->disabled(),
                            Textarea::make('yaml')
                                ->label('/etc/crowdsec/parsers/s02-enrich/rivocp-allowlist.yaml')
                                ->default($guide['allowlist_yaml'])
                                ->rows(8)
                                ->disabled(),
                        ];
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrowdSecNodes::route('/'),
            'create' => CreateCrowdSecNode::route('/create'),
            'edit' => EditCrowdSecNode::route('/{record}/edit'),
        ];
    }
}
