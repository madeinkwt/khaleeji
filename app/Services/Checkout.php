<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Mosque;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class Checkout
{
    /**
     * Turn the cart into an order. Returns [order, redirectUrl|null].
     * Wallet orders are paid at once; online orders wait for the gateway.
     */
    public static function placeOrder(User $user, array $data, string $channel = 'web'): array
    {
        $mosque = $data['destination'] === 'mosque';
        $lines = Cart::lines($mosque);
        if ($lines->isEmpty()) {
            throw new RuntimeException(__('app.cart_empty'));
        }

        $address = null;
        $mosqueModel = null;
        $fee = 0.0;
        if ($mosque) {
            $mosqueModel = Mosque::active()->findOrFail($data['mosque_id']);
            $snapshot = $mosqueModel->tr('name').' - '.$mosqueModel->area->tr('name');
        } else {
            $address = Address::where('user_id', $user->id)->with('area')->findOrFail($data['address_id']);
            $fee = (float) $address->area->delivery_fee;
            $snapshot = $address->summary();
        }

        $subtotal = round($lines->sum('total'), 3);
        $points = ! empty($data['use_points']) ? Loyalty::redeemablePoints($user, $subtotal + $fee) : 0;
        $discount = Loyalty::valueOf($points);
        $total = round(max(0, $subtotal + $fee - $discount), 3);
        $method = $data['payment_method'];

        if ($method === 'wallet' && (float) $user->wallet_balance < $total) {
            throw new RuntimeException(__('app.wallet_insufficient'));
        }

        $order = DB::transaction(function () use ($user, $data, $lines, $address, $mosqueModel, $snapshot, $subtotal, $fee, $discount, $points, $total, $method) {
            $order = Order::create([
                'number' => 'KH'.now()->format('ymd').strtoupper(Str::random(4)),
                'user_id' => $user->id,
                'destination' => $data['destination'],
                'address_id' => $address?->id,
                'mosque_id' => $mosqueModel?->id,
                'address_snapshot' => $snapshot,
                'payment_method' => $method,
                'subtotal' => $subtotal,
                'delivery_fee' => $fee,
                'discount' => $discount,
                'points_redeemed' => $points,
                'points_earned' => Loyalty::pointsFor($total),
                'total' => $total,
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'name' => $line->product->tr('name').($line->product->tr('pack') ? ' - '.$line->product->tr('pack') : ''),
                    'quantity' => $line->qty,
                    'unit_price' => $line->product->price,
                    'total' => $line->total,
                ]);
            }
            Loyalty::change($user, -$points, 'redeem', $order->number);

            return $order;
        });

        Cart::clear();

        if ($method === 'wallet' || $total <= 0) {
            if ($total > 0) {
                Wallet::debit($user, $total, 'payment', ['reference' => $order->number, 'description' => __('app.order').' '.$order->number]);
            }
            Payments::fulfil($user, 'order', ['order_id' => $order->id], $method, $total);

            return [$order->fresh(), null];
        }

        return [$order, Payments::start($user, 'order', $total, $method, ['order_id' => $order->id], $channel)];
    }
}
