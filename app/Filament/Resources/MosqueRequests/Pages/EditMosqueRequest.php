<?php

namespace App\Filament\Resources\MosqueRequests\Pages;

use App\Filament\Resources\MosqueRequests\MosqueRequestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMosqueRequest extends EditRecord
{
    protected static string $resource = MosqueRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
