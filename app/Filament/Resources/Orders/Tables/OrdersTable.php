<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public const STATUS = ['pending' => 'Awaiting payment', 'confirmed' => 'Confirmed', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->searchable()->weight('bold'),
                TextColumn::make('created_at')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Customer')->description(fn (Order $r) => $r->user?->phone)->searchable(['name', 'phone']),
                TextColumn::make('destination')->badge()->color(fn ($state) => $state === 'mosque' ? 'info' : 'gray'),
                TextColumn::make('address_snapshot')->label('Deliver to')->limit(40)->tooltip(fn (Order $r) => $r->address_snapshot)->wrap(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => self::STATUS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'confirmed' => 'info', 'out_for_delivery' => 'warning', 'delivered' => 'success', 'cancelled' => 'danger', default => 'gray' }),
                TextColumn::make('payment_method')->label('Paid by'),
                TextColumn::make('payment_status')->badge()->color(fn ($state) => $state === 'paid' ? 'success' : ($state === 'failed' ? 'danger' : 'gray')),
                TextColumn::make('total')->numeric(3)->suffix(' KWD')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(self::STATUS),
                SelectFilter::make('destination')->options(['home' => 'Home', 'mosque' => 'Mosque']),
                SelectFilter::make('payment_status')->options(['unpaid' => 'Unpaid', 'paid' => 'Paid', 'failed' => 'Failed']),
            ])
            ->recordActions([
                Action::make('out')->label('Out for delivery')->icon('heroicon-o-truck')->color('warning')
                    ->visible(fn (Order $r) => $r->status === 'confirmed')
                    ->action(fn (Order $r) => $r->update(['status' => 'out_for_delivery'])),
                Action::make('delivered')->label('Delivered')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Order $r) => $r->status === 'out_for_delivery')
                    ->action(fn (Order $r) => $r->update(['status' => 'delivered'])),
                EditAction::make(),
            ]);
    }
}
