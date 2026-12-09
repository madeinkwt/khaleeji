<?php

namespace App\Filament\Resources\MosqueRequests\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class MosqueRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'phone')->searchable(),
                Select::make('area_id')
                    ->relationship('area', 'name_en')->searchable()->preload(),
                TextInput::make('mosque_name')
                    ->required(),
                TextInput::make('block'),
                TextInput::make('street'),
                Textarea::make('notes')
                    ->columnSpanFull(),
                Select::make('status')->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])
                    ->required()
                    ->default('pending'),
            ]);
    }
}
