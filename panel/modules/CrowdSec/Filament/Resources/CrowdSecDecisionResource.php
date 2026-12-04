<?php

namespace RivoCP\CrowdSec\Filament\Resources;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RivoCP\CrowdSec\Filament\Resources\Pages\CreateCrowdSecDecision;
use RivoCP\CrowdSec\Filament\Resources\Pages\ListCrowdSecDecisions;
use RivoCP\CrowdSec\Models\CrowdSecDecision;

class CrowdSecDecisionResource extends Resource
{
    protected static ?string $model = CrowdSecDecision::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static ?int $navigationSort = 3;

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
        return \App\Support\RivoLang::label('{CrowdSec-Sperre}', '{CrowdSec Decision}');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Aktive Sperren & Entscheidungen}', '{Active Bans & Decisions}');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('{Aktive Sperren (CrowdSec)}', '{Active Bans & Decisions}');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('scope')
                ->label('Scope')
                ->options([
                    'Ip' => 'IP Address',
                    'Range' => 'CIDR Range',
                    'Country' => 'Country Code (ISO)',
                    'AS' => 'ASN',
                ])
                ->default('Ip')
                ->required(),
            TextInput::make('value')
                ->label('Target Value')
                ->placeholder('198.51.100.42')
                ->required(),
            Select::make('decision_type')
                ->label('Action')
                ->options([
                    'ban' => 'Ban (Drop)',
                    'captcha' => 'Captcha Challenge',
                    'throttle' => 'Throttle',
                ])
                ->default('ban')
                ->required(),
            TextInput::make('duration')
                ->label('Duration')
                ->default('24h')
                ->placeholder('4h, 24h, 7d')
                ->required(),
            TextInput::make('reason')
                ->label('Reason')
                ->default('manual')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('scope')->label('Scope')->badge(),
                TextColumn::make('value')->label('Target')->searchable()->sortable(),
                TextColumn::make('decision_type')->label('Action')->badge()->color(fn (?string $s) => match ($s) {
                    'ban' => 'danger',
                    'captcha' => 'warning',
                    default => 'info',
                }),
                TextColumn::make('duration')->label('Duration'),
                TextColumn::make('reason')->label('Reason')->limit(35),
                TextColumn::make('origin')->label('Origin')->badge()->color('gray'),
            ])
            ->recordActions([
                DeleteAction::make()->label('Unban'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrowdSecDecisions::route('/'),
            'create' => CreateCrowdSecDecision::route('/create'),
        ];
    }
}
