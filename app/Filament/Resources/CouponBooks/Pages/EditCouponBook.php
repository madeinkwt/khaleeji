<?php

namespace App\Filament\Resources\CouponBooks\Pages;

use App\Filament\Resources\CouponBooks\CouponBookResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCouponBook extends EditRecord
{
    protected static string $resource = CouponBookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
