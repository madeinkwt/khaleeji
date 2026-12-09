<?php

namespace App\Filament\Resources\Mosques;

use App\Filament\Resources\Mosques\Pages\CreateMosque;
use App\Filament\Resources\Mosques\Pages\EditMosque;
use App\Filament\Resources\Mosques\Pages\ListMosques;
use App\Filament\Resources\Mosques\Schemas\MosqueForm;
use App\Filament\Resources\Mosques\Tables\MosquesTable;
use App\Models\Mosque;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MosqueResource extends Resource
{
    protected static ?string $model = Mosque::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;


    protected static string|\UnitEnum|null $navigationGroup = 'Places';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return MosqueForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MosquesTable::configure($table);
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
            'index' => ListMosques::route('/'),
            'create' => CreateMosque::route('/create'),
            'edit' => EditMosque::route('/{record}/edit'),
        ];
    }
}
