<?php

namespace App\Filament\Resources\PromoNotifications;

use App\Filament\Resources\PromoNotifications\Pages\CreatePromoNotification;
use App\Filament\Resources\PromoNotifications\Pages\EditPromoNotification;
use App\Filament\Resources\PromoNotifications\Pages\ListPromoNotifications;
use App\Filament\Resources\PromoNotifications\Schemas\PromoNotificationForm;
use App\Filament\Resources\PromoNotifications\Tables\PromoNotificationsTable;
use App\Models\PromoNotification;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PromoNotificationResource extends Resource
{
    protected static ?string $model = PromoNotification::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Notifications';

    protected static ?string $modelLabel = 'Notification';

    public static function form(Schema $schema): Schema
    {
        return PromoNotificationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PromoNotificationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromoNotifications::route('/'),
            'create' => CreatePromoNotification::route('/create'),
            'edit' => EditPromoNotification::route('/{record}/edit'),
        ];
    }
}
