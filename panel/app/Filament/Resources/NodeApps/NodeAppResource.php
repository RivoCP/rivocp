<?php

namespace App\Filament\Resources\NodeApps;

use App\Filament\Resources\NodeApps\Pages\CreateNodeApp;
use App\Filament\Resources\NodeApps\Pages\EditNodeApp;
use App\Filament\Resources\NodeApps\Pages\ListNodeApps;
use App\Models\NodeApp;
use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NodeAppResource extends Resource
{
    protected static ?string $model = NodeApp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static ?int $navigationSort = 25;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::nav('sites', 'Websites', 'Sites');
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
            Section::make('App & Runtime')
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
                ])->columns(2),
            Section::make('Deployment & Build')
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
                        ->label('Build Command')
                        ->default('npm ci && npm run build'),
                    TextInput::make('start_command')
                        ->label('Start Command')
                        ->default('npm start')
                        ->required(),
                    Textarea::make('env_vars_plain')
                        ->label('Umgebungsvariablen (.env — verschlüsselt gespeichert)')
                        ->rows(4)
                        ->placeholder("NODE_ENV=production\nAPI_KEY=secret")
                        ->dehydrated(false)
                        ->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('app_name')->label('App')->searchable()->sortable(),
                TextColumn::make('domain')->label('Domain')->searchable()->sortable(),
                TextColumn::make('node_version')->label('Node')->badge()->formatStateUsing(fn ($state) => 'v' . $state),
                TextColumn::make('listen_port')->label('Port')->formatStateUsing(fn ($state) => '127.0.0.1:' . $state),
                TextColumn::make('status')->label('Status')->badge(),
                IconColumn::make('active')->label('Aktiv')->boolean()->getStateUsing(fn ($record): bool => $record?->active === 'y'),
            ])
            ->recordActions([
                Action::make('redeploy')
                    ->label('Redeploy')
                    ->icon(Heroicon::OutlinedRocketLaunch)
                    ->color('info')
                    ->action(function (NodeApp $record) {
                        $record->status = 'pending';
                        $record->save();

                        Notification::make()
                            ->title("Redeploy für {$record->app_name} ausgelöst")
                            ->body('rivocpd baut & startet den systemd-Dienst neu.')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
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
