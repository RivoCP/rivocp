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
        return \App\Support\RivoLang::label('CrowdSec-Sperre', 'CrowdSec Decision');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('Aktive Sperren & Entscheidungen', 'Active Bans & Decisions');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('CrowdSec (IPS)', 'CrowdSec (IPS)');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('scope')
                ->label(\App\Support\RivoLang::label('Bereich', 'Scope'))
                ->options([
                    'Ip' => 'IP Address',
                    'Range' => 'CIDR Range',
                    'Country' => 'Country Code (ISO)',
                    'AS' => 'ASN',
                ])
                ->default('Ip')
                ->required(),
            TextInput::make('value')
                ->label(\App\Support\RivoLang::label('Zielwert', 'Target Value'))
                ->placeholder('198.51.100.42')
                ->required(),
            Select::make('decision_type')
                ->label(\App\Support\RivoLang::label('Aktion', 'Action'))
                ->options([
                    'ban' => 'Ban (Drop)',
                    'captcha' => 'Captcha Challenge',
                    'throttle' => 'Throttle',
                ])
                ->default('ban')
                ->required(),
            TextInput::make('duration')
                ->label(\App\Support\RivoLang::label('Dauer', 'Duration'))
                ->default('24h')
                ->placeholder('4h, 24h, 7d')
                ->required(),
            TextInput::make('reason')
                ->label(\App\Support\RivoLang::label('Grund', 'Reason'))
                ->default('manual')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('scope')->label(\App\Support\RivoLang::label('Bereich', 'Scope'))->badge(),
                TextColumn::make('value')->label(\App\Support\RivoLang::label('Ziel', 'Target'))->searchable()->sortable(),
                TextColumn::make('decision_type')->label(\App\Support\RivoLang::label('Aktion', 'Action'))->badge()->color(fn (?string $s) => match ($s) {
                    'ban' => 'danger',
                    'captcha' => 'warning',
                    default => 'info',
                }),
                TextColumn::make('duration')->label(\App\Support\RivoLang::label('Dauer', 'Duration')),
                TextColumn::make('reason')->label(\App\Support\RivoLang::label('Grund', 'Reason'))->limit(35),
                TextColumn::make('origin')->label(\App\Support\RivoLang::label('Herkunft', 'Origin'))->badge()->color('gray'),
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
