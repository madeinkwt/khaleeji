<?php

namespace App\Filament\Resources\MosqueRequests\Pages;

use App\Filament\Resources\MosqueRequests\MosqueRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMosqueRequests extends ListRecords
{
    protected static string $resource = MosqueRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
