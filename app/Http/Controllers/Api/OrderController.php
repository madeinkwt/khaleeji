<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Present;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Setting;
use App\Services\Cart;
use App\Services\Checkout;
use App\Services\Loyalty;
use App\Services\Reorder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class OrderController extends Controller
{
    /** Price a cart before ordering: lines, delivery fee, points the customer can use. */
    public function quote(Request $request)
    {
        $data = $this->cartData($request, false);
        $user = $request->user();
        $mosque = $data['destination'] === 'mosque';
        $lines = Cart::lines($mosque);
        $fee = 0.0;
        if (! $mosque && ! empty($data['address_id'])) {
            $address = Address::with('area')->where('user_id', $user->id)->find($data['address_id']);
            $fee = $address ? (float) $address->area->delivery_fee : 0.0;
        }
        $subtotal = round($lines->sum('total'), 3);
        $redeemable = Loyalty::redeemablePoints($user, $subtotal + $fee);
        $discount = ! empty($data['use_points']) ? Loyalty::valueOf($redeemable) : 0.0;

        return response()->json([
            'lines' => $lines->map(fn ($l) => ['product' => Present::product($l->product), 'qty' => $l->qty, 'total' => Present::money($l->total)])->values(),
            'subtotal' => $subtotal,
            'delivery_fee' => Present::money($fee),
            'redeemable_points' => $redeemable,
            'redeemable_value' => Present::money(Loyalty::valueOf($redeemable)),
            'discount' => Present::money($discount),
            'total' => Present::money(max(0, $subtotal + $fee - $discount)),
            'min_order' => Present::money(Setting::get('min_order')),
            'wallet_balance' => Present::money($user->wallet_balance),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->cartData($request, true);
        $min = (float) Setting::get('min_order');
        if ($min > 0 && Cart::subtotal($data['destination'] === 'mosque') < $min) {
            return response()->json(['message' => __('app.min_order', ['amount' => money($min)])], 422);
        }

        try {
            [$order, $paymentUrl] = Checkout::placeOrder($request->user(), $data, 'app');
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['order' => Present::order($order->refresh()->load('items'), true), 'payment_url' => $paymentUrl], 201);
    }

    public function index(Request $request)
    {
        $orders = $request->user()->orders()->latest()->paginate(20);

        return response()->json([
            'data' => collect($orders->items())->map(fn ($o) => Present::order($o)),
            'meta' => ['current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage()],
        ]);
    }

    public function show(Request $request, string $number)
    {
        $order = $request->user()->orders()->with('items')->where('number', $number)->firstOrFail();

        return response()->json(['data' => Present::order($order, true)]);
    }

    /** Returns the products to add. The app keeps the cart on the phone. */
    public function reorder(Request $request, string $number)
    {
        $order = $request->user()->orders()->where('number', $number)->firstOrFail();
        $lines = Reorder::lines($order);
        if ($lines->isEmpty()) {
            return response()->json(['message' => __('app.reorder_unavailable')], 422);
        }

        return response()->json([
            'added' => (int) $lines->sum('qty'),
            'items' => $lines->map(fn ($line) => [
                'product_id' => $line['product']->id,
                'qty' => $line['qty'],
                'product' => Present::product($line['product']),
            ])->values(),
        ]);
    }

    private function cartData(Request $request, bool $placing): array
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.qty' => 'required|integer|min:1|max:999',
            'destination' => ['required', Rule::in(['home', 'mosque'])],
            'address_id' => ($placing ? 'required_if:destination,home|' : '').'nullable|integer',
            'mosque_id' => ($placing ? 'required_if:destination,mosque|' : '').'nullable|integer',
            'payment_method' => [$placing ? 'required' : 'nullable', Rule::in(['wallet', 'knet', 'card', 'apple_pay'])],
            'use_points' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
        ], [
            'address_id.required_if' => __('app.select_address'),
            'mosque_id.required_if' => __('app.select_mosque'),
        ]);
        Cart::useItems(collect($data['items'])->mapWithKeys(fn ($i) => [$i['product_id'] => $i['qty']])->all());

        return $data;
    }
}
