<?php

namespace App\Filament\Resources\WalletTransactions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WalletTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'phone')->searchable()
                    ->required(),
                Select::make('type')->options(['topup' => 'Top-up', 'payment' => 'Payment', 'refund' => 'Refund', 'adjustment' => 'Adjustment'])
                    ->required(),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                TextInput::make('balance_after')
                    ->required()
                    ->numeric(),
                Select::make('payment_method')->options(['wallet' => 'Wallet', 'knet' => 'KNET', 'card' => 'Card', 'apple_pay' => 'Apple Pay', 'coupon' => 'Coupons']),
                TextInput::make('reference'),
                TextInput::make('description'),
            ]);
    }
}
