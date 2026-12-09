<?php

namespace App\Services;

use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Loyalty
{
    /** Points earned for spending an amount in KWD (default 10 points per KWD). */
    public static function pointsFor(float $kwd): int
    {
        return (int) floor($kwd * (int) Setting::get('points_per_kwd'));
    }

    /** KWD value of a number of points (default 200 points = KWD 1). */
    public static function valueOf(int $points): float
    {
        return round($points / max(1, (int) Setting::get('points_per_kwd_redeem')), 3);
    }

    /** Largest number of points usable against an amount, in whole redeem blocks. */
    public static function redeemablePoints(User $user, float $amount): int
    {
        $rate = max(1, (int) Setting::get('points_per_kwd_redeem'));
        $byAmount = (int) floor($amount * $rate);
        $usable = min($user->points, $byAmount);

        return $usable - ($usable % $rate === 0 ? 0 : $usable % $rate);
    }

    public static function change(User $user, int $points, string $reason, ?string $reference = null): void
    {
        if ($points === 0) {
            return;
        }
        DB::transaction(function () use ($user, $points, $reason, $reference) {
            $user = User::lockForUpdate()->find($user->id);
            $balance = max(0, $user->points + $points);
            $user->forceFill(['points' => $balance])->save();
            PointTransaction::create([
                'user_id' => $user->id, 'points' => $points, 'balance_after' => $balance,
                'reason' => $reason, 'reference' => $reference,
            ]);
        });
        $user->refresh();
    }
}
