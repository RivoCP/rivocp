<?php

namespace App\Livewire;

use App\Models\MailDomain;
use App\Models\MailForwarding;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Livewire\Component;

class MailDomainForwardingsManager extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public MailDomain $record;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        if (! $user->isAdmin()) {
            abort_unless(in_array((int) ($this->record->sys_groupid ?? 0), $user->accessibleGroupIds(), true), 403);
        }
    }

    public function table(Table $table): Table
    {
        $domain = strtolower(trim((string) ($this->record->domain ?? '')));

        return $table
            ->query(fn (): Builder => MailForwarding::query()
                ->where(function (Builder $q) use ($domain): void {
                    $q->where('source', 'like', '%@' . $domain)
                        ->orWhere('source', '@' . $domain);
                })
                ->orderBy('source'))
            ->columns([
                TextColumn::make('type')
                    ->label(RivoLang::label('Typ', 'Type'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'forward' => 'info',
                        'alias' => 'success',
                        'catchall' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('source')
                    ->label(RivoLang::label('Quelle', 'Source'))
                    ->weight('semibold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('destination')
                    ->label(RivoLang::label('Ziel(e)', 'Destination(s)'))
                    ->limit(42)
                    ->wrap()
                    ->searchable(),
                IconColumn::make('active')
                    ->label(RivoLang::label('Aktiv', 'Active'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => ($record?->active ?? 'y') === 'y'),
            ])
            ->headerActions([
                Action::make('catchall_wizard')
                    ->label(RivoLang::label('Catch-All Assistent', 'Catch-All Wizard'))
                    ->icon(Heroicon::OutlinedInboxArrowDown)
                    ->color('warning')
                    ->modalHeading(RivoLang::label("Catch-All für @{$domain}", "Catch-All for @{$domain}"))
                    ->fillForm(function () use ($domain): array {
                        $existing = MailForwarding::query()
                            ->where('source', '@' . $domain)
                            ->where('type', 'catchall')
                            ->first();

                        return [
                            'enabled' => $existing !== null && ($existing->active ?? 'n') === 'y',
                            'destination' => (string) ($existing?->destination ?? ''),
                        ];
                    })
                    ->form([
                        Placeholder::make('spam_notice')
                            ->label('')
                            ->content(new HtmlString(
                                '<div style="padding:10px 12px;border-radius:8px;border:1px solid rgba(245,158,11,0.4);background:rgba(245,158,11,0.08);font-size:12px;">'
                                . '<strong>Hinweis:</strong> Catch-All fängt alle E-Mails an unbekannte Adressen unter <code>@' . e($domain) . '</code> auf. Das kann das Spam-Aufkommen erhöhen.'
                                . '</div>'
                            )),
                        Toggle::make('enabled')
                            ->label(RivoLang::label('Catch-All aktivieren', 'Enable Catch-All')),
                        TextInput::make('destination')
                            ->label(RivoLang::label('Ziel-Postfach / E-Mail-Adresse', 'Destination Mailbox / Email'))
                            ->placeholder('info@' . $domain)
                            ->email(),
                    ])
                    ->action(function (array $data) use ($domain): void {
                        $existing = MailForwarding::query()
                            ->where('source', '@' . $domain)
                            ->where('type', 'catchall')
                            ->first();

                        if (empty($data['enabled'])) {
                            if ($existing) {
                                $existing->update(['active' => 'n']);
                            }
                            Notification::make()
                                ->title(RivoLang::label('Catch-All deaktiviert', 'Catch-All disabled'))
                                ->success()
                                ->send();

                            return;
                        }

                        $dest = trim((string) ($data['destination'] ?? ''));
                        if ($dest === '') {
                            Notification::make()
                                ->title(RivoLang::label('Bitte Ziel-E-Mail angeben', 'Please provide a destination email'))
                                ->danger()
                                ->send();

                            return;
                        }

                        if ($existing) {
                            $existing->update(['destination' => $dest, 'active' => 'y']);
                        } else {
                            MailForwarding::query()->create([
                                'server_id' => (int) ($this->record->server_id ?: 1),
                                'type' => 'catchall',
                                'source' => '@' . $domain,
                                'destination' => $dest,
                                'active' => 'y',
                            ]);
                        }

                        Notification::make()
                            ->title(RivoLang::label("Catch-All aktiv → {$dest}", "Catch-All active → {$dest}"))
                            ->success()
                            ->send();
                    }),
                CreateAction::make('create_forwarding')
                    ->label(RivoLang::label('Weiterleitung anlegen', 'Add Forward / Alias'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->form($this->forwardingFormSchema($domain))
                    ->mutateFormDataUsing(function (array $data) use ($domain): array {
                        $src = strtolower(trim((string) ($data['source_local'] ?? '')));
                        $source = $src === '' || $src === '*' ? ('@' . $domain) : (str_contains($src, '@') ? $src : ($src . '@' . $domain));

                        return [
                            'server_id' => (int) ($this->record->server_id ?: 1),
                            'type' => (string) ($data['type'] ?? 'forward'),
                            'source' => $source,
                            'destination' => trim((string) ($data['destination'] ?? '')),
                            'active' => ! empty($data['is_active']) ? 'y' : 'n',
                        ];
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip(RivoLang::label('Bearbeiten', 'Edit'))
                    ->form($this->forwardingFormSchema($domain))
                    ->mutateRecordDataUsing(function (array $data, MailForwarding $record) use ($domain): array {
                        $src = (string) $record->source;
                        $data['source_local'] = $src === ('@' . $domain) ? '*' : (explode('@', $src)[0] ?? '');
                        $data['is_active'] = ($record->active ?? 'y') === 'y';

                        return $data;
                    })
                    ->mutateFormDataUsing(function (array $data) use ($domain): array {
                        $src = strtolower(trim((string) ($data['source_local'] ?? '')));
                        $source = $src === '' || $src === '*' ? ('@' . $domain) : (str_contains($src, '@') ? $src : ($src . '@' . $domain));

                        return [
                            'type' => (string) ($data['type'] ?? 'forward'),
                            'source' => $source,
                            'destination' => trim((string) ($data['destination'] ?? '')),
                            'active' => ! empty($data['is_active']) ? 'y' : 'n',
                        ];
                    }),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip(RivoLang::label('Löschen', 'Delete')),
            ])
            ->emptyStateHeading(RivoLang::label('Keine Weiterleitungen oder Aliase', 'No forwards or aliases yet'))
            ->emptyStateDescription(RivoLang::label("Legen Sie oben Weiterleitungen, Aliase oder Catch-All für @{$domain} an.", "Create forwards, aliases, or catch-all addresses for @{$domain} above."));
    }

    /**
     * @return array<int, mixed>
     */
    private function forwardingFormSchema(string $domain): array
    {
        return [
            Select::make('type')
                ->label(RivoLang::label('Typ', 'Type'))
                ->options([
                    'forward' => RivoLang::label('Weiterleitung (Forward)', 'Forward'),
                    'alias' => 'Alias',
                    'catchall' => 'Catch-All (*@' . $domain . ')',
                ])
                ->default('forward')
                ->required(),
            TextInput::make('source_local')
                ->label(RivoLang::label('Quell-Adresse (* für Catch-All)', 'Source (* for Catch-All)'))
                ->suffix('@' . $domain)
                ->placeholder('kontakt')
                ->required(),
            Textarea::make('destination')
                ->label(RivoLang::label('Ziel-E-Mail-Adresse(n)', 'Destination Email(s)'))
                ->placeholder('ziel@example.com')
                ->rows(2)
                ->required(),
            Toggle::make('is_active')
                ->label(RivoLang::label('Aktiv', 'Active'))
                ->default(true),
        ];
    }

    public function render()
    {
        return view('livewire.mail-domain-forwardings-manager');
    }
}
