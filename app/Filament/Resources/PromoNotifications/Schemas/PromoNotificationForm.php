<?php

namespace App\Filament\Resources\PromoNotifications\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PromoNotificationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title_ar')->required()->maxLength(255),
                TextInput::make('title_en')->required()->maxLength(255),
                Textarea::make('body_ar')->required()->columnSpanFull(),
                Textarea::make('body_en')->required()->columnSpanFull(),
                TextInput::make('link')->maxLength(255)->helperText('Optional path or URL, such as /offers'),
                DateTimePicker::make('starts_at'),
                DateTimePicker::make('ends_at'),
                Toggle::make('is_active')->default(true),
                TextInput::make('sort')->required()->numeric()->default(0),
            ]);
    }
}
