<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name'),
                TextInput::make('phone')->tel()->helperText('Format 965XXXXXXXX')->unique(ignoreRecord: true),
                TextInput::make('email')->email()->unique(ignoreRecord: true),
                Select::make('locale')->options(['ar' => 'Arabic', 'en' => 'English'])->default('ar')->required(),
                Toggle::make('is_admin')->label('Admin (can open this panel)'),
                TextInput::make('password')->password()->revealable()
                    ->helperText('Only for admins. Leave empty to keep the current password.')
                    ->dehydrated(fn ($state) => filled($state)),
                TextInput::make('wallet_balance')->prefix('KWD')->disabled()->dehydrated(false)
                    ->helperText('Change with the "Adjust wallet" action in the list.'),
                TextInput::make('points')->disabled()->dehydrated(false),
            ]);
    }
}
