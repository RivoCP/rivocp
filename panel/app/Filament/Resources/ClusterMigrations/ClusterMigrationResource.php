<?php

namespace App\Filament\Resources\ClusterMigrations;

use App\Filament\Resources\ClusterMigrations\Pages\CreateClusterMigration;
use App\Filament\Resources\ClusterMigrations\Pages\ListClusterMigrations;
use App\Models\ClusterMigration;
use App\Models\Server;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClusterMigrationResource extends Resource
{
    protected static ?string $model = ClusterMigration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsPointingOut;

    protected static ?int $navigationSort = 7;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('system');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('Cluster-Migration', 'Cluster Migration');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Cluster-Migrationen', 'Cluster Migrations');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Cluster-Live-Migrationen', 'Cluster Live Migrations');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(\App\Support\RivoLang::label('Ressource zwischen Cluster-Nodes migrieren', 'Migrate Resource Between Cluster Nodes'))
                ->columns(2)
                ->schema([
                    Select::make('resource_type')
                        ->label('Resource Type')
                        ->options([
                            'web_domain' => 'Website (Files + Vhost + SSL)',
                            'database' => 'Database (Dump + Restore + Grants)',
                            'mailbox' => 'Mailbox (Maildir + Sieve + Quota)',
                        ])
                        ->required(),
                    TextInput::make('resource_id')->label('Resource ID')->numeric()->required(),
                    TextInput::make('resource_label')->label('Label / Domain / DB Name')->placeholder('example.com')->required()->maxLength(255),
                    Select::make('source_server_id')
                        ->label(\App\Support\RivoLang::label('Quell-Server', 'Source Server'))
                        ->options(fn () => Server::query()->pluck('server_name', 'server_id'))
                        ->required(),
                    Select::make('target_server_id')
                        ->label(\App\Support\RivoLang::label('Ziel-Server', 'Target Server'))
                        ->options(fn () => Server::query()->pluck('server_name', 'server_id'))
                        ->different('source_server_id')
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('resource_type')->label(\App\Support\RivoLang::label('Typ', 'Type'))->badge(),
                TextColumn::make('resource_label')->label('Resource')->searchable()->sortable(),
                TextColumn::make('sourceServer.server_name')->label('From'),
                TextColumn::make('targetServer.server_name')->label('To'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'completed' => 'success',
                    'running' => 'info',
                    'failed' => 'danger',
                    default => 'warning',
                }),
                TextColumn::make('progress_percent')->label('Progress')->suffix('%'),
                TextColumn::make('created_at')->label('Queued At')->dateTime()->sortable(),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClusterMigrations::route('/'),
            'create' => CreateClusterMigration::route('/create'),
        ];
    }
}
