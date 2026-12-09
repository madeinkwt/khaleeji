<?php

namespace App\Services;

use App\Models\Address;
use App\Models\CouponBook;
use App\Models\Order;
use App\Models\Package;
use App\Models\PaperCoupon;
use App\Models\User;
use App\Models\UserCoupon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Purchases shared by the website and the mobile API. */
class Purchases
{
    /**
     * Pay for something from the wallet straight away, or start an online payment.
     * Returns the payment URL for online methods, null when already paid.
     */
    public static function pay(User $user, string $purpose, float $price, string $method, array $payload, string $description, string $channel = 'web'): ?string
    {
        if ($method !== 'wallet') {
            return Payments::start($user, $purpose, $price, $method, $payload, $channel);
        }
        if ((float) $user->wallet_balance < $price) {
            throw new RuntimeException(__('app.wallet_insufficient'));
        }
        DB::transaction(function () use ($user, $price, $purpose, $payload, $description) {
            Wallet::debit($user, $price, 'payment', ['description' => $description]);
            Payments::fulfil($user, $purpose, $payload, 'wallet', $price);
        });

        return null;
    }

    public static function subscribe(User $user, Package $package, array $data, string $channel = 'web'): ?string
    {
        $payload = [
            'package_id' => $package->id,
            'destination' => $data['destination'],
            'address_id' => $data['destination'] === 'home' ? $data['address_id'] : null,
            'mosque_id' => $data['destination'] === 'mosque' ? $data['mosque_id'] : null,
            'auto_renew' => (bool) ($data['auto_renew'] ?? false),
        ];

        return static::pay($user, 'subscription', (float) $package->price, $data['payment_method'], $payload, $package->tr('name'), $channel);
    }

    public static function buyCouponBook(User $user, CouponBook $book, string $method, string $channel = 'web'): ?string
    {
        return static::pay($user, 'coupon_book', (float) $book->price, $method, ['coupon_book_id' => $book->id], $book->tr('name'), $channel);
    }

    public static function redeemPaper(User $user, string $code): bool
    {
        $code = strtoupper(trim($code));

        return DB::transaction(function () use ($code, $user) {
            $paper = PaperCoupon::lockForUpdate()->where('code', $code)->whereNull('redeemed_at')->first();
            if (! $paper) {
                return false;
            }
            $paper->update(['redeemed_by' => $user->id, 'redeemed_at' => now()]);
            UserCoupon::create([
                'user_id' => $user->id, 'product_id' => $paper->product_id,
                'total' => $paper->coupons, 'remaining' => $paper->coupons, 'source' => 'paper',
            ]);

            return true;
        });
    }

    /** Spend coupons on a delivery to one of the customer's addresses. */
    public static function useCoupons(User $user, UserCoupon $coupon, int $qty, int $addressId): Order
    {
        $order = DB::transaction(function () use ($coupon, $qty, $addressId, $user) {
            $coupon = UserCoupon::lockForUpdate()->with('product')->find($coupon->id);
            if (! $coupon || $coupon->user_id !== $user->id || $coupon->remaining < $qty) {
                return null;
            }
            $address = Address::with('area')->where('user_id', $user->id)->findOrFail($addressId);
            $coupon->decrement('remaining', $qty);
            $order = Order::create([
                'number' => 'KH'.now()->format('ymd').strtoupper(Str::random(4)),
                'user_id' => $user->id, 'destination' => 'home', 'address_id' => $address->id,
                'address_snapshot' => $address->summary(), 'status' => 'confirmed',
                'payment_method' => 'coupon', 'payment_status' => 'paid',
                'subtotal' => 0, 'total' => 0,
            ]);
            $order->items()->create([
                'product_id' => $coupon->product_id,
                'name' => $coupon->product->tr('name').($coupon->product->tr('pack') ? ' - '.$coupon->product->tr('pack') : ''),
                'quantity' => $qty, 'unit_price' => 0, 'total' => 0,
            ]);

            return $order;
        });

        if (! $order) {
            throw new RuntimeException(__('app.not_enough_coupons'));
        }

        return $order;
    }
}
