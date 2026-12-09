<?php

namespace App\Filament\Resources\PaperCoupons\Pages;

use App\Filament\Resources\PaperCoupons\PaperCouponResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaperCoupon extends EditRecord
{
    protected static string $resource = PaperCouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
