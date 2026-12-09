<?php

namespace App\Filament\Resources\PaperCoupons\Pages;

use App\Filament\Resources\PaperCoupons\PaperCouponResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaperCoupons extends ListRecords
{
    protected static string $resource = PaperCouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
