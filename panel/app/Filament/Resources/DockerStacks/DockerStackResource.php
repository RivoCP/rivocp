<?php

namespace App\Filament\Resources\DockerStacks;

use App\Filament\Resources\DockerStacks\Pages\CreateDockerStack;
use App\Filament\Resources\DockerStacks\Pages\EditDockerStack;
use App\Filament\Resources\DockerStacks\Pages\ListDockerStacks;
use App\Models\DockerStack;
use App\Services\ModuleRegistry;
use App\Support\DockerAppTemplateCatalog;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class DockerStackResource extends Resource
{
    protected static ?string $model = DockerStack::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCubeTransparent;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return Auth::user()?->typ === 'admin';
    }

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('docker');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Docker & Compose', 'Docker & Compose');
    }

    public static function getModelLabel(): string
    {
        return RivoLang::label('Docker-Stack', 'Docker Stack');
    }

    public static function getPluralModelLabel(): string
    {
        return RivoLang::label('Docker-Stacks', 'Docker Stacks');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Stack & Routing')
                ->schema([
                    Select::make('app_template')
                        ->label(RivoLang::label('1-Klick App-Vorlage (optional)', '1-Click App Template (optional)'))
                        ->placeholder(RivoLang::label('Benutzerdefiniertes compose.yaml', 'Custom compose.yaml'))
                        ->options(DockerAppTemplateCatalog::options())
                        ->live()
                        ->dehydrated(false)
                        ->visibleOn('create')
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state === null || $state === '') {
                                return;
                            }
                            $tpl = DockerAppTemplateCatalog::templates()[$state] ?? null;
                            if (! is_array($tpl)) {
                                return;
                            }
                            $set('stack_name', $tpl['stack_name']);
                            $set('internal_port', $tpl['port']);
                            $set('memory_limit', $tpl['memory']);
                            $set('compose_yaml', $tpl['compose']);
                            $set('env_vars_plain', $tpl['env']);
                        })
                        ->columnSpanFull(),
                    Select::make('server_id')
                        ->label('Docker Node')
                        ->options(fn () => app(ModuleRegistry::class)->serverOptionsForModule('web'))
                        ->default(1)
                        ->required(),
                    TextInput::make('stack_name')
                        ->label('Stack-Name (Slug)')
                        ->regex('/^[a-z][a-z0-9_-]{1,31}$/')
                        ->placeholder('uptime-kuma')
                        ->required(),
                    TextInput::make('domain')
                        ->label('Domain (optional)')
                        ->placeholder('status.example.com'),
                    Select::make('proxy_mode')
                        ->label('Reverse Proxy Modus')
                        ->options([
                            'nginx' => 'NGINX (HTTP/2+3 + WebSocket — All-in-One Empfohlen)',
                            'traefik' => 'Traefik v3 (Automatische Docker-Labels + ACME)',
                            'none' => 'Kein Proxy (nur interner Container)',
                        ])
                        ->default('nginx')
                        ->required(),
                    TextInput::make('internal_port')
                        ->label('Container / Host Port')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(65535)
                        ->default(8095)
                        ->required(),
                    Select::make('ssl_enabled')
                        ->label('SSL / Let\'s Encrypt')
                        ->options(['y' => 'Aktiviert', 'n' => 'Deaktiviert'])
                        ->default('y'),
                    TextInput::make('cpu_limit')->label('CPU Limit')->default('1.0'),
                    TextInput::make('memory_limit')->label('RAM Limit')->default('512m'),
                    Select::make('desired_state')
                        ->label('Ziel-Zustand')
                        ->options(['running' => 'Running', 'stopped' => 'Stopped'])
                        ->default('running')
                        ->required(),
                ])->columns(2),
            Section::make('GitHub Auto-Deploy & compose.yaml')
                ->description('Optionales GitHub-Repository (Auto-Deploy per X-Hub-Signature-256 Webhook) oder direktes compose.yaml.')
                ->schema([
                    TextInput::make('git_repo')
                        ->label('GitHub Repository URL (optional)')
                        ->url()
                        ->live(onBlur: true)
                        ->placeholder('https://github.com/org/my-docker-app.git'),
                    TextInput::make('git_branch')
                        ->label('GitHub Branch')
                        ->default('main')
                        ->visible(fn (Get $get): bool => trim((string) ($get('git_repo') ?? '')) !== ''),
                    TextInput::make('compose_path')
                        ->label('Compose-Datei im Repo')
                        ->default('compose.yaml')
                        ->visible(fn (Get $get): bool => trim((string) ($get('git_repo') ?? '')) !== ''),
                    Textarea::make('compose_yaml')
                        ->label('docker compose.yaml')
                        ->rows(12)
                        ->default("services:\n  app:\n    image: nginx:alpine\n    restart: unless-stopped\n    ports:\n      - \"127.0.0.1:8095:80\"\n")
                        ->required()
                        ->columnSpanFull(),
                    Textarea::make('env_vars_plain')
                        ->label('Umgebungsvariablen (.env — verschlüsselt gespeichert)')
                        ->rows(4)
                        ->dehydrated(false)
                        ->columnSpanFull(),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('stack_name')->label('Stack')->searchable()->sortable(),
                TextColumn::make('domain')->label('Domain')->searchable()->placeholder('—'),
                TextColumn::make('proxy_mode')->label('Proxy')->badge()->formatStateUsing(fn ($state) => strtoupper((string) $state)),
                TextColumn::make('internal_port')->label('Port'),
                TextColumn::make('desired_state')->label('Ziel')->badge()->color(fn ($state) => $state === 'running' ? 'success' : 'gray'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                Action::make('start_stack')
                    ->label('Deploy / Start')
                    ->icon(Heroicon::OutlinedPlay)
                    ->color('success')
                    ->action(function (DockerStack $record) {
                        $record->desired_state = 'running';
                        $record->status = 'pending';
                        $record->save();

                        Notification::make()->title("Stack {$record->stack_name} wird gestartet")->success()->send();
                    }),
                Action::make('stop_stack')
                    ->label('Stop')
                    ->icon(Heroicon::OutlinedStop)
                    ->color('warning')
                    ->action(function (DockerStack $record) {
                        $record->desired_state = 'stopped';
                        $record->status = 'pending';
                        $record->save();

                        Notification::make()->title("Stack {$record->stack_name} wird gestoppt")->warning()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDockerStacks::route('/'),
            'create' => CreateDockerStack::route('/create'),
            'edit' => EditDockerStack::route('/{record}/edit'),
        ];
    }
}
