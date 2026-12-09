<?php

namespace App\Filament\Resources\MosqueRequests;

use App\Filament\Resources\MosqueRequests\Pages\EditMosqueRequest;
use App\Filament\Resources\MosqueRequests\Pages\ListMosqueRequests;
use App\Filament\Resources\MosqueRequests\Schemas\MosqueRequestForm;
use App\Filament\Resources\MosqueRequests\Tables\MosqueRequestsTable;
use App\Models\MosqueRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MosqueRequestResource extends Resource
{
    protected static ?string $model = MosqueRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;


    protected static string|\UnitEnum|null $navigationGroup = 'Customers';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return MosqueRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MosqueRequestsTable::configure($table);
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
            'index' => ListMosqueRequests::route('/'),
            'edit' => EditMosqueRequest::route('/{record}/edit'),
        ];
    }
}
