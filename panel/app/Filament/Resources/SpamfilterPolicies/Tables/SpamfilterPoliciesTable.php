<?php

namespace App\Filament\Resources\SpamfilterPolicies\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SpamfilterPoliciesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('policy_name')->label('Policy Name')->searchable()->sortable(),
                TextColumn::make('virus_lover')->label('Virus Lover')->badge(),
                TextColumn::make('spam_lover')->label('Spam Lover')->badge(),
                TextColumn::make('rspamd_greylisting')->label('Greylisting')->badge(),
                TextColumn::make('rspamd_spam_tag_level')->label('Tag Score'),
                TextColumn::make('rspamd_spam_kill_level')->label('Reject Score'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
