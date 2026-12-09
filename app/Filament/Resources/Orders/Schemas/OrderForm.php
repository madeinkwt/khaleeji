<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Resources\Orders\Tables\OrdersTable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Delivery')->columns(2)->schema([
                    Select::make('status')->options(OrdersTable::STATUS)->required(),
                    DatePicker::make('delivery_date'),
                    Textarea::make('address_snapshot')->label('Deliver to')->disabled()->columnSpanFull(),
                    Textarea::make('notes')->label('Customer notes')->disabled()->columnSpanFull(),
                ]),
                Section::make('Items')->schema([
                    Repeater::make('items')->relationship()->disabled()->addable(false)->deletable(false)->columns(3)->schema([
                        TextInput::make('name'),
                        TextInput::make('quantity'),
                        TextInput::make('total')->suffix('KWD'),
                    ]),
                ]),
                Section::make('Payment')->columns(3)->schema([
                    TextInput::make('number')->disabled(),
                    TextInput::make('payment_method')->disabled(),
                    Select::make('payment_status')->options(['unpaid' => 'Unpaid', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded'])->disabled(),
                    TextInput::make('subtotal')->disabled()->suffix('KWD'),
                    TextInput::make('delivery_fee')->disabled()->suffix('KWD'),
                    TextInput::make('discount')->disabled()->suffix('KWD'),
                    TextInput::make('total')->disabled()->suffix('KWD'),
                    TextInput::make('points_redeemed')->disabled(),
                    TextInput::make('points_earned')->disabled(),
                ]),
            ]);
    }
}
