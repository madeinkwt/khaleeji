<?php

namespace App\Services;

use App\Models\CouponBook;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserCoupon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Payments
{
    public const ONLINE_METHODS = ['knet', 'card', 'apple_pay'];

    /** Create a pending online payment and return the URL to send the customer to. */
    public static function start(User $user, string $purpose, float $amount, string $method, array $payload, string $channel = 'web'): string
    {
        $payment = Payment::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'purpose' => $purpose,
            'payload' => $payload,
            'amount' => round($amount, 3),
            'method' => $method,
            'gateway' => config('khaleeji.payment_gateway'),
            'channel' => $channel,
        ]);

        return $channel === 'app' ? route('pay.app', $payment->uuid) : route('pay.demo', $payment->uuid);
    }

    /** Mark a payment paid and deliver what was bought. Safe to call twice. */
    public static function succeed(Payment $payment, ?string $reference = null): void
    {
        DB::transaction(function () use ($payment, $reference) {
            $payment = Payment::lockForUpdate()->find($payment->id);
            if ($payment->status === 'paid') {
                return;
            }
            $payment->update(['status' => 'paid', 'gateway_reference' => $reference]);
            $result = static::fulfil($payment->user, $payment->purpose, $payment->payload, $payment->method, (float) $payment->amount, $reference);
            if ($result) {
                $payment->update(['result_type' => $result::class, 'result_id' => $result->getKey()]);
            }
        });
    }

    public static function fail(Payment $payment): void
    {
        if ($payment->status !== 'pending') {
            return;
        }
        $payment->update(['status' => 'failed']);
        if ($payment->purpose === 'order') {
            $order = Order::find($payment->payload['order_id'] ?? 0);
            if ($order && $order->payment_status === 'unpaid') {
                $order->update(['payment_status' => 'failed', 'status' => 'cancelled']);
                // Give back any points the customer had put towards this order.
                Loyalty::change($order->user, $order->points_redeemed, 'refund', $order->number);
            }
        }
    }

    /** Deliver a purchase once its money is in. */
    public static function fulfil(User $user, string $purpose, array $payload, string $method, float $amount, ?string $reference = null)
    {
        switch ($purpose) {
            case 'order':
                $order = Order::findOrFail($payload['order_id']);
                $order->update(['payment_status' => 'paid', 'status' => 'confirmed']);
                Loyalty::change($user, $order->points_earned, 'order', $order->number);

                return $order;

            case 'topup':
                return Wallet::credit($user, $amount, 'topup', [
                    'payment_method' => $method, 'reference' => $reference,
                    'description' => __('app.wallet_topup'),
                ]);

            case 'subscription':
                return Subscriptions::create($user, Package::findOrFail($payload['package_id']), $payload, $method, $amount);

            case 'coupon_book':
                $book = CouponBook::findOrFail($payload['coupon_book_id']);

                return UserCoupon::create([
                    'user_id' => $user->id,
                    'coupon_book_id' => $book->id,
                    'product_id' => $book->product_id,
                    'total' => $book->coupons + $book->bonus_coupons,
                    'remaining' => $book->coupons + $book->bonus_coupons,
                    'source' => 'ecoupon',
                    'payment_method' => $method,
                    'price_paid' => $amount,
                ]);
        }

        return null;
    }
}
