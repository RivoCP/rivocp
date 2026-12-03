<?php

namespace App\Filament\Resources\SpamfilterPolicies\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SpamfilterPolicyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('policy_name')->label('Policy Name')->required()->maxLength(64),
            Select::make('virus_lover')->label('Virus Lover')->options(['N' => 'No', 'Y' => 'Yes'])->default('N'),
            Select::make('spam_lover')->label('Spam Lover')->options(['N' => 'No', 'Y' => 'Yes'])->default('N'),
            Select::make('rspamd_greylisting')->label('Rspamd Greylisting')->options(['y' => 'Yes', 'n' => 'No'])->default('n'),
            TextInput::make('rspamd_spam_greylisting_level')->label('Greylisting Score')->numeric()->default(4),
            TextInput::make('rspamd_spam_tag_level')->label('Spam Tag Score')->numeric()->default(6),
            TextInput::make('rspamd_spam_tag_method')->label('Tag Method')->default('add_header'),
            TextInput::make('rspamd_spam_kill_level')->label('Spam Reject Score')->numeric()->default(15),
        ]);
    }
}
