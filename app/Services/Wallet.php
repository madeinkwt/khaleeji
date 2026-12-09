<?php

namespace App\Services;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Wallet
{
    public static function credit(User $user, float $amount, string $type, array $extra = []): WalletTransaction
    {
        return static::apply($user, abs($amount), $type, $extra);
    }

    public static function debit(User $user, float $amount, string $type, array $extra = []): WalletTransaction
    {
        return static::apply($user, -abs($amount), $type, $extra);
    }

    private static function apply(User $user, float $amount, string $type, array $extra): WalletTransaction
    {
        $tx = DB::transaction(function () use ($user, $amount, $type, $extra) {
            $locked = User::lockForUpdate()->find($user->id);
            $balance = round((float) $locked->wallet_balance + $amount, 3);
            if ($balance < 0) {
                throw new RuntimeException(__('app.wallet_insufficient'));
            }
            $locked->forceFill(['wallet_balance' => $balance])->save();

            return WalletTransaction::create(array_merge($extra, [
                'user_id' => $locked->id, 'type' => $type, 'amount' => $amount, 'balance_after' => $balance,
            ]));
        });
        $user->refresh();

        return $tx;
    }
}
