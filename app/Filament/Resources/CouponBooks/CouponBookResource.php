<?php

namespace App\Filament\Resources\CouponBooks;

use App\Filament\Resources\CouponBooks\Pages\CreateCouponBook;
use App\Filament\Resources\CouponBooks\Pages\EditCouponBook;
use App\Filament\Resources\CouponBooks\Pages\ListCouponBooks;
use App\Filament\Resources\CouponBooks\Schemas\CouponBookForm;
use App\Filament\Resources\CouponBooks\Tables\CouponBooksTable;
use App\Models\CouponBook;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CouponBookResource extends Resource
{
    protected static ?string $model = CouponBook::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;


    protected static string|\UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return CouponBookForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CouponBooksTable::configure($table);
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
            'index' => ListCouponBooks::route('/'),
            'create' => CreateCouponBook::route('/create'),
            'edit' => EditCouponBook::route('/{record}/edit'),
        ];
    }
}
