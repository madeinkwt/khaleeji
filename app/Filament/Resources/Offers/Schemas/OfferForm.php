<?php

namespace App\Filament\Resources\Offers\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class OfferForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name_ar')->required()->maxLength(255),
                TextInput::make('name_en')->required()->maxLength(255),
                Textarea::make('description_ar')->columnSpanFull(),
                Textarea::make('description_en')->columnSpanFull(),
                FileUpload::make('image')->disk('public')->directory('uploads')->image(),
                Toggle::make('is_active')->default(true),
                TextInput::make('sort')->required()->numeric()->default(0),
                Repeater::make('items')
                    ->relationship()
                    ->schema([
                        Select::make('product_id')
                            ->relationship('product', 'name_en')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('quantity')->required()->numeric()->minValue(1)->default(1),
                    ])
                    ->columnSpanFull()
                    ->minItems(1)
                    ->defaultItems(1),
            ]);
    }
}
