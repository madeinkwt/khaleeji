<?php

namespace App\Filament\Resources\CouponBooks\Pages;

use App\Filament\Resources\CouponBooks\CouponBookResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCouponBooks extends ListRecords
{
    protected static string $resource = CouponBookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
