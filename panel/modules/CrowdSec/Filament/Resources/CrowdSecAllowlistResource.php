<?php

namespace RivoCP\CrowdSec\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\CrowdSec\Filament\Resources\Pages\CreateCrowdSecAllowlist;
use RivoCP\CrowdSec\Filament\Resources\Pages\EditCrowdSecAllowlist;
use RivoCP\CrowdSec\Filament\Resources\Pages\ListCrowdSecAllowlists;
use RivoCP\CrowdSec\Models\CrowdSecAllowlist;

class CrowdSecAllowlistResource extends Resource
{
    protected static ?string $model = CrowdSecAllowlist::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static ?int $navigationSort = 4;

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
        return \App\Support\RivoLang::label('Vertrauenswürdige Allowlist', 'Trusted Allowlist');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Vertrauenswürdige Allowlists', 'Trusted Allowlists');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('Vertrauenswürdige Allowlists', 'Trusted Allowlists');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('cidr')
                ->label('Trusted IP / CIDR')
                ->placeholder('203.0.113.10/32')
                ->required()
                ->maxLength(64),
            TextInput::make('label')
                ->label(\App\Support\RivoLang::label('Beschreibung', 'Description'))
                ->placeholder('Admin Office VPN')
                ->maxLength(128),
            TextInput::make('server_id')
                ->label('Server ID (0 = Global Cluster-Wide)')
                ->numeric()
                ->default(0)
                ->required(),
            Toggle::make('active')
                ->label(\App\Support\RivoLang::label('Aktiv', 'Active'))
                ->formatStateUsing(fn ($state) => $state === 'y' || $state === true)
                ->dehydrateStateUsing(fn ($s) => $s ? 'y' : 'n')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(\App\Support\RivoLang::label('Keine vertrauenswürdigen Allowlists', 'No trusted allowlists'))
            ->columns([
                TextColumn::make('cidr')->label('IP / CIDR')->searchable()->sortable(),
                TextColumn::make('label')->label(\App\Support\RivoLang::label('Beschreibung', 'Description'))->searchable(),
                TextColumn::make('server_id')->label(\App\Support\RivoLang::label('Bereich', 'Scope'))->formatStateUsing(fn ($s) => (int) $s === 0 ? 'Global Cluster' : "Server #{$s}")->badge(),
                IconColumn::make('active')->label(\App\Support\RivoLang::label('Aktiv', 'Active'))->boolean()->getStateUsing(fn ($record) => $record?->active === 'y'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrowdSecAllowlists::route('/'),
            'create' => CreateCrowdSecAllowlist::route('/create'),
            'edit' => EditCrowdSecAllowlist::route('/{record}/edit'),
        ];
    }
}
