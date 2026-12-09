<?php

namespace App\Filament\Resources\PaperCoupons\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaperCouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                Select::make('product_id')
                    ->relationship('product', 'name_en')->preload()
                    ->required(),
                TextInput::make('coupons')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('redeemed_by')
                    ->numeric(),
                DateTimePicker::make('redeemed_at'),
            ]);
    }
}
