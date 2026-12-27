<?php

namespace RivoCP\Python\Filament\Resources;

use App\Services\ModuleRegistry;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use RivoCP\Python\Filament\Resources\Pages\CreatePythonApp;
use RivoCP\Python\Filament\Resources\Pages\EditPythonApp;
use RivoCP\Python\Filament\Resources\Pages\ListPythonApps;
use RivoCP\Python\Models\PythonApp;

class PythonAppResource extends Resource
{
    protected static ?string $model = PythonApp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isAdmin() && DbSchema::hasTable('rivo_python_apps');
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('docker');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Python-Apps', 'Python Apps');
    }

    public static function getModelLabel(): string
    {
        return RivoLang::label('Python-App', 'Python App');
    }

    public static function getPluralModelLabel(): string
    {
        return RivoLang::label('Python-Apps', 'Python Apps');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(RivoLang::label('Python-Anwendung (venv + Gunicorn / Uvicorn)', 'Python Application (venv + Gunicorn / Uvicorn)'))
                ->description(RivoLang::label(
                    'Legt automatisch eine isolierte Python-venv an, installiert requirements.txt und richtet einen systemd-Service + NGINX/Caddy Reverse-Proxy ein.',
                    'Automatically creates an isolated Python venv, installs requirements.txt, and configures a systemd service + NGINX/Caddy reverse proxy.'
                ))
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Server')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('web'))
                        ->default(1)
                        ->required(),
                    TextInput::make('name')->label('App-Name')->placeholder('Mein FastAPI Backend')->required(),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->regex('/^[a-z][a-z0-9_-]{1,31}$/')
                        ->placeholder('fastapi-backend')
                        ->required(),
                    TextInput::make('domain')->label('Domain')->placeholder('api.example.com')->required(),
                    TextInput::make('app_root')->label('App-Verzeichnis')->default('/var/www/python-apps')->required(),
                    Select::make('python_version')
                        ->label(RivoLang::label('Python-Version', 'Python Version'))
                        ->options(fn ($record): array => \App\Support\WebServerDetector::pythonVersionOptions(is_object($record) ? (string) ($record->python_version ?? '') : null))
                        ->default(fn (): string => array_key_first(\App\Support\WebServerDetector::pythonVersionOptions()) ?? '3.12')
                        ->selectablePlaceholder(false)
                        ->required(),
                    Select::make('server_type')
                        ->label('WSGI / ASGI Server')
                        ->options([
                            'gunicorn' => 'Gunicorn (Flask / Django / WSGI)',
                            'uvicorn' => 'Uvicorn (FastAPI / Starlette / ASGI)',
                        ])
                        ->default('gunicorn')
                        ->required(),
                    TextInput::make('entrypoint')->label('Entrypoint')->placeholder('app:app oder main:app')->default('app:app')->required(),
                    TextInput::make('workers')->label('Worker-Prozesse')->numeric()->minValue(1)->maxValue(16)->default(2)->required(),
                    TextInput::make('internal_port')->label('Interner Port (127.0.0.1)')->numeric()->minValue(1024)->maxValue(65535)->default(8200)->required(),
                    Select::make('proxy_mode')
                        ->label(RivoLang::label('Reverse-Proxy', 'Reverse Proxy'))
                        ->options(fn ($record): array => \App\Support\WebServerDetector::proxyModeOptions(false, is_object($record) ? (string) ($record->proxy_mode ?? '') : null))
                        ->default(fn (): string => \App\Support\WebServerDetector::defaultProxyMode())
                        ->selectablePlaceholder(false)
                        ->required(),
                    Select::make('desired_state')
                        ->label('Status')
                        ->options(['running' => 'Running', 'stopped' => 'Stopped'])
                        ->default('running')
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('App')->searchable()->sortable(),
                TextColumn::make('domain')->label('Domain')->searchable(),
                TextColumn::make('server_type')->label('Runtime')->badge(),
                TextColumn::make('internal_port')->label('Port')->fontFamily('mono'),
                TextColumn::make('proxy_mode')->label('Proxy')->badge(),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPythonApps::route('/'),
            'create' => CreatePythonApp::route('/create'),
            'edit' => EditPythonApp::route('/{record}/edit'),
        ];
    }
}
