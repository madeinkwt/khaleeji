<?php

namespace App\Filament\Resources\PaperCoupons;

use App\Filament\Resources\PaperCoupons\Pages\CreatePaperCoupon;
use App\Filament\Resources\PaperCoupons\Pages\EditPaperCoupon;
use App\Filament\Resources\PaperCoupons\Pages\ListPaperCoupons;
use App\Filament\Resources\PaperCoupons\Schemas\PaperCouponForm;
use App\Filament\Resources\PaperCoupons\Tables\PaperCouponsTable;
use App\Models\PaperCoupon;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PaperCouponResource extends Resource
{
    protected static ?string $model = PaperCoupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;


    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return PaperCouponForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaperCouponsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaperCoupons::route('/'),
            'create' => CreatePaperCoupon::route('/create'),
            'edit' => EditPaperCoupon::route('/{record}/edit'),
        ];
    }
}
