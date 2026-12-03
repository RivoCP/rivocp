<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Models\IspconfigUser;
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
                    ->label('Company')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contact_name')
                    ->label('Contact')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('username')
                    ->label('Username')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('city')
                    ->label('City')
                    ->toggleable(),
                IconColumn::make('canceled')
                    ->label('Active')
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->canceled !== 'y'),
            ])
            ->recordActions([
                Action::make('impersonate')
                    ->label('Login as')
                    ->icon(Heroicon::OutlinedArrowRightOnRectangle)
                    ->color('warning')
                    ->visible(function ($record): bool {
                        $user = Auth::user();

                        return $user instanceof IspconfigUser
                            && ($user->isAdmin() || $user->isReseller())
                            && ! session()->has('rivocp_impersonator_id');
                    })
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        /** @var IspconfigUser $current */
                        $current = Auth::user();

                        if (! $current->isAdmin() && ! in_array((int) $record->client_id, $current->accessibleClientIds(), true)) {
                            abort(403);
                        }

                        $target = IspconfigUser::where('client_id', (int) $record->client_id)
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
