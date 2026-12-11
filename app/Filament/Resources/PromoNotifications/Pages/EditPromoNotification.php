<?php

namespace App\Filament\Resources\PromoNotifications\Pages;

use App\Filament\Resources\PromoNotifications\PromoNotificationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPromoNotification extends EditRecord
{
    protected static string $resource = PromoNotificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
