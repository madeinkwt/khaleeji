<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use App\Models\User;
use App\Services\Loyalty;
use App\Services\Wallet;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('email_verified_at')
                    ->dateTime()
                    ->sortable(),
                IconColumn::make('is_admin')
                    ->boolean(),
                TextColumn::make('locale')
                    ->searchable(),
                TextColumn::make('wallet_balance')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('points')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('phone_verified_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
                Action::make('wallet')->label('Adjust wallet')->icon('heroicon-o-wallet')
                    ->schema([
                        TextInput::make('amount')->numeric()->required()->helperText('Positive adds, negative removes (KWD)'),
                        TextInput::make('description')->required()->maxLength(120),
                    ])
                    ->action(function (User $record, array $data) {
                        $amount = (float) $data['amount'];
                        try {
                            $amount >= 0
                                ? Wallet::credit($record, $amount, 'adjustment', ['description' => $data['description']])
                                : Wallet::debit($record, $amount, 'adjustment', ['description' => $data['description']]);
                            Notification::make()->title('Wallet updated')->success()->send();
                        } catch (\RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('points')->label('Adjust points')->icon('heroicon-o-star')
                    ->schema([TextInput::make('points')->integer()->required()->helperText('Positive adds, negative removes')])
                    ->action(function (User $record, array $data) {
                        Loyalty::change($record, (int) $data['points'], 'adjustment', 'admin');
                        Notification::make()->title('Points updated')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
