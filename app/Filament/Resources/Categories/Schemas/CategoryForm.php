<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->required(),
                TextInput::make('name_ar')
                    ->required(),
                TextInput::make('name_en')
                    ->required(),
                Select::make('icon')->options(['bottle' => 'Bottle', 'gallon' => 'Gallon', 'tag' => 'Offer tag', 'mosque' => 'Mosque', 'calendar' => 'Calendar', 'gift' => 'Gift', 'drop' => 'Drop'])
                    ->required()
                    ->default('bottle'),
                TextInput::make('sort')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
