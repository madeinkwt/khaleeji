<?php

namespace App\Filament\Resources\Subscriptions\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SubscriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'phone')->searchable()
                    ->required(),
                Select::make('package_id')
                    ->relationship('package', 'name_en')->preload()
                    ->required(),
                Select::make('destination')->options(['home' => 'Home', 'mosque' => 'Mosque'])
                    ->required()
                    ->default('home'),
                Select::make('address_id')
                    ->relationship('address', 'id')->disabled(),
                Select::make('mosque_id')
                    ->relationship('mosque', 'name_en')->searchable(),
                Select::make('status')->options(['active' => 'Active', 'paused' => 'Paused', 'cancelled' => 'Cancelled', 'expired' => 'Expired'])
                    ->required()
                    ->default('active'),
                Toggle::make('auto_renew')
                    ->required(),
                TextInput::make('deliveries_left')
                    ->required()
                    ->numeric(),
                DatePicker::make('starts_at')
                    ->required(),
                DatePicker::make('ends_at')
                    ->required(),
                DatePicker::make('next_delivery_at'),
                TextInput::make('price_paid')
                    ->required()
                    ->numeric(),
                Select::make('payment_method')->options(['wallet' => 'Wallet', 'knet' => 'KNET', 'card' => 'Card', 'apple_pay' => 'Apple Pay', 'coupon' => 'Coupons'])
                    ->required(),
            ]);
    }
}
