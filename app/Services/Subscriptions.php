<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;

class Subscriptions
{
    public static function create(User $user, Package $package, array $payload, string $method, float $paid): Subscription
    {
        $start = CarbonImmutable::today()->addDay();
        $end = $package->period === 'monthly' ? $start->addMonth()->subDay() : $start->addYear()->subDay();

        return Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'destination' => $payload['destination'] ?? 'home',
            'address_id' => $payload['address_id'] ?? null,
            'mosque_id' => $payload['mosque_id'] ?? null,
            'auto_renew' => (bool) ($payload['auto_renew'] ?? true),
            'deliveries_left' => $package->deliveries,
            'starts_at' => $start,
            'ends_at' => $end,
            'next_delivery_at' => $start,
            'price_paid' => $paid,
            'payment_method' => $method,
        ]);
    }

    /** Days between deliveries for a package. */
    public static function interval(Package $package): int
    {
        $days = $package->period === 'monthly' ? 30 : 365;

        return max(1, intdiv($days, max(1, $package->deliveries)));
    }

    /** Renew ended subscriptions that have auto-renew on, paying from the wallet. */
    public static function renewDue(): int
    {
        $renewed = 0;
        Subscription::with(['package', 'user'])->where('status', 'active')
            ->where('ends_at', '<', today())->each(function (Subscription $sub) use (&$renewed) {
                $price = (float) $sub->package->price;
                if (! $sub->auto_renew || ! $sub->package->is_active || (float) $sub->user->wallet_balance < $price) {
                    $sub->update(['status' => 'expired']);

                    return;
                }
                Wallet::debit($sub->user, $price, 'payment', ['description' => __('app.subscription_renewal')]);
                $start = CarbonImmutable::parse($sub->ends_at)->addDay();
                $sub->update([
                    'starts_at' => $start,
                    'ends_at' => $sub->package->period === 'monthly' ? $start->addMonth()->subDay() : $start->addYear()->subDay(),
                    'deliveries_left' => $sub->package->deliveries,
                    'next_delivery_at' => $start,
                    'price_paid' => $price,
                    'payment_method' => 'wallet',
                ]);
                $renewed++;
            });

        return $renewed;
    }
}
