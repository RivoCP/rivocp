<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Models\RivoUser;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('client_id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('company_name')
                    ->label(\App\Support\RivoLang::label('Firma', 'Company'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contact_name')
                    ->label(\App\Support\RivoLang::label('Kontakt', 'Contact'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('username')
                    ->label(\App\Support\RivoLang::label('Benutzername', 'Username'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(\App\Support\RivoLang::label('E-Mail', 'Email'))
                    ->searchable(),
                TextColumn::make('city')
                    ->label(\App\Support\RivoLang::label('Stadt', 'City'))
                    ->toggleable(),
                IconColumn::make('canceled')
                    ->label(\App\Support\RivoLang::label('Aktiv', 'Active'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->canceled !== 'y'),
            ])
            ->recordActions([
                Action::make('impersonate')
                    ->label(\App\Support\RivoLang::label('Anmelden als', 'Login as'))
                    ->icon(Heroicon::OutlinedArrowRightOnRectangle)
                    ->color('warning')
                    ->visible(function ($record): bool {
                        $user = Auth::user();

                        return $user instanceof RivoUser
                            && ($user->isAdmin() || $user->isReseller())
                            && ! session()->has('rivocp_impersonator_id');
                    })
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        /** @var RivoUser $current */
                        $current = Auth::user();

                        if (! $current->isAdmin() && ! in_array((int) $record->client_id, $current->accessibleClientIds(), true)) {
                            abort(403);
                        }

                        $target = RivoUser::where('client_id', (int) $record->client_id)
                            ->where('typ', 'user')
                            ->where('active', 1)
                            ->first();

                        if (! $target) {
                            Notification::make()
                                ->title('No active CP user found for this client')
                                ->danger()
                                ->send();

                            return;
                        }

                        session()->put('rivocp_impersonator_id', (int) $current->userid);
                        Auth::login($target);
                        session()->regenerate();

                        return redirect('/admin');
                    }),
                EditAction::make(),
            ]);
    }
}
