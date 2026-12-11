<?php

namespace App\Filament\Resources\Certifications\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CertificationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name_ar')->required()->maxLength(255),
                TextInput::make('name_en')->required()->maxLength(255),
                FileUpload::make('image')->disk('public')->directory('uploads')->image(),
                Toggle::make('is_active')->default(true),
                TextInput::make('sort')->required()->numeric()->default(0),
            ]);
    }
}
