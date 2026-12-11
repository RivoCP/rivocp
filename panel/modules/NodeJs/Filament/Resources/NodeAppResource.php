<?php

namespace RivoCP\NodeJs\Filament\Resources;

use App\Livewire\GitDeployTargetManager;
use App\Models\NodeApp;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\NodeJs\Filament\Resources\Pages\CreateNodeApp;
use RivoCP\NodeJs\Filament\Resources\Pages\EditNodeApp;
use RivoCP\NodeJs\Filament\Resources\Pages\ListNodeApps;

class NodeAppResource extends Resource
{
    protected static ?string $model = NodeApp::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('docker');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Node.js Apps', 'Node.js Apps');
    }

    public static function getModelLabel(): string
    {
        return RivoLang::label('Node.js-App', 'Node.js App');
    }

    public static function getPluralModelLabel(): string
    {
        return RivoLang::label('Node.js-Apps', 'Node.js Apps');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('NodeApp')
                ->vertical()
                ->columnSpanFull()
                ->extraAttributes(['class' => 'rivo-website-tabs'])
                ->tabs([
                    Tab::make(RivoLang::label('App & Runtime', 'App & Runtime'))
                        ->icon(Heroicon::OutlinedCommandLine)
                        ->schema([
                            Section::make('App & Runtime')
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    Select::make('server_id')
                                        ->label('Web Server')
                                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('web'))
                                        ->default(1)
                                        ->required(),
                                    TextInput::make('app_name')
                                        ->label('App-Slug (systemd Service)')
                                        ->regex('/^[a-z][a-z0-9_-]{1,31}$/')
                                        ->placeholder('my-nextjs-app')
                                        ->required(),
                                    TextInput::make('domain')
                                        ->label('Domain')
                                        ->placeholder('app.example.com')
                                        ->required(),
                                    Select::make('node_version')
                                        ->label('Node.js Version (fnm)')
                                        ->options([
                                            '24' => 'Node.js 24 (Current)',
                                            '22' => 'Node.js 22 LTS (Empfohlen)',
                                            '20' => 'Node.js 20 LTS',
                                        ])
                                        ->default('22')
                                        ->required(),
                                    TextInput::make('listen_port')
                                        ->label('Interner Loopback-Port (127.0.0.1)')
                                        ->numeric()
                                        ->minValue(3000)
                                        ->maxValue(65000)
                                        ->default(fn () => NodeApp::nextAvailablePort(1))
                                        ->required(),
                                    Select::make('ssl_enabled')
                                        ->label('SSL / Let\'s Encrypt (EC-256)')
                                        ->options(['y' => 'Aktiviert', 'n' => 'Deaktiviert'])
                                        ->default('y'),
                                    Select::make('active')
                                        ->label('Aktiv')
                                        ->options(['y' => 'Ja', 'n' => 'Nein'])
                                        ->default('y'),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Build & .env', 'Build & .env'))
                        ->icon(Heroicon::OutlinedWrenchScrewdriver)
                        ->schema([
                            Section::make('Build, Start & Umgebungsvariablen')
                                ->compact()
                                ->columns(2)
                                ->schema([
                                    TextInput::make('git_repo')
                                        ->label('Git Repository URL (optional)')
                                        ->url()
                                        ->placeholder('https://github.com/org/app.git'),
                                    TextInput::make('git_branch')
                                        ->label('Git Branch')
                                        ->default('main')
                                        ->required(),
                                    TextInput::make('build_command')
                                        ->label(\App\Support\RivoLang::label('Build-Befehl', 'Build Command'))
                                        ->default('npm ci && npm run build'),
                                    TextInput::make('start_command')
                                        ->label(\App\Support\RivoLang::label('Start-Befehl', 'Start Command'))
                                        ->default('npm start')
                                        ->required(),
                                    Textarea::make('env_vars_plain')
                                        ->label('Umgebungsvariablen (.env — AES-256 verschlüsselt)')
                                        ->rows(6)
                                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                                        ->placeholder("NODE_ENV=production\nAPI_KEY=secret")
                                        ->dehydrated(false)
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make(RivoLang::label('Git-Deploy', 'Git Deploy'))
                        ->icon(Heroicon::OutlinedCodeBracketSquare)
                        ->visible(fn ($record): bool => $record !== null && app(ModuleRegistry::class)->isEnabled('github'))
                        ->schema([
                            Livewire::make(
                                GitDeployTargetManager::class,
                                fn ($record): array => [
                                    'targetType' => 'website',
                                    'targetId' => (int) ($record?->id ?? 0),
                                    'targetLabel' => (string) ($record?->app_name ?? ''),
                                    'serverId' => (int) ($record?->server_id ?? 1),
                                ]
                            )->key('node-app-git-deploy-manager'),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('app_name')->label('App')->weight('semibold')->searchable()->sortable(),
                TextColumn::make('domain')->label('Domain')->searchable()->sortable(),
                TextColumn::make('node_version')->label('Node')->badge()->formatStateUsing(fn ($state) => 'v' . $state),
                TextColumn::make('listen_port')->label('Port')->fontFamily('mono')->formatStateUsing(fn ($state) => '127.0.0.1:' . $state),
                TextColumn::make('status')->label('Status')->badge(),
                IconColumn::make('active')->label('Aktiv')->boolean()->getStateUsing(fn ($record): bool => $record?->active === 'y'),
            ])
            ->recordActions([
                Action::make('redeploy')
                    ->icon(Heroicon::OutlinedRocketLaunch)
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Redeploy')
                    ->action(function (NodeApp $record): void {
                        $record->status = 'pending';
                        $record->save();

                        Notification::make()
                            ->title("Redeploy für {$record->app_name} ausgelöst")
                            ->body('rivocpd baut & startet den systemd-Dienst neu.')
                            ->success()
                            ->send();
                    }),
                EditAction::make()->iconButton()->tooltip('Bearbeiten'),
                DeleteAction::make()->iconButton()->tooltip('Löschen'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNodeApps::route('/'),
            'create' => CreateNodeApp::route('/create'),
            'edit' => EditNodeApp::route('/{record}/edit'),
        ];
    }
}
