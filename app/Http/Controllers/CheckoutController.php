<?php

namespace App\Http\Controllers;

use App\Models\Mosque;
use App\Models\Setting;
use App\Services\Cart;
use App\Services\Checkout;
use App\Services\Loyalty;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $destination = $request->query('to', session('destination', 'home')) === 'mosque' ? 'mosque' : 'home';
        session(['destination' => $destination]);
        $lines = Cart::lines($destination === 'mosque');
        if ($lines->isEmpty()) {
            return redirect()->route('cart')->with('err', $destination === 'mosque' && Cart::count() ? __('app.mosque_note') : __('app.cart_empty'));
        }
        $addresses = $user->addresses()->with('area')->orderByDesc('is_default')->get();
        $mosque = $destination === 'mosque' && session('mosque_id') ? Mosque::with('area')->find(session('mosque_id')) : null;
        $address = $addresses->firstWhere('id', (int) $request->query('address')) ?? $addresses->first();
        $subtotal = round($lines->sum('total'), 3);
        $fee = $destination === 'home' && $address ? (float) $address->area->delivery_fee : 0;
        $redeemable = Loyalty::redeemablePoints($user, $subtotal + $fee);

        return view('shop.checkout', [
            'lines' => $lines, 'destination' => $destination, 'addresses' => $addresses, 'address' => $address,
            'mosque' => $mosque, 'subtotal' => $subtotal, 'fee' => $fee, 'redeemable' => $redeemable,
            'redeemValue' => Loyalty::valueOf($redeemable), 'minOrder' => (float) Setting::get('min_order'),
        ]);
    }

    public function place(Request $request)
    {
        $data = $request->validate([
            'destination' => ['required', Rule::in(['home', 'mosque'])],
            'address_id' => 'required_if:destination,home|nullable|integer',
            'mosque_id' => 'required_if:destination,mosque|nullable|integer',
            'payment_method' => ['required', Rule::in(['wallet', 'knet', 'card', 'apple_pay'])],
            'use_points' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
        ], [
            'address_id.required_if' => __('app.select_address'),
            'mosque_id.required_if' => __('app.select_mosque'),
        ]);

        $min = (float) Setting::get('min_order');
        if ($min > 0 && Cart::subtotal($data['destination'] === 'mosque') < $min) {
            return back()->with('err', __('app.min_order', ['amount' => money($min)]));
        }

        try {
            [$order, $redirect] = Checkout::placeOrder($request->user(), $data);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }
        session()->forget(['destination', 'mosque_id']);

        return $redirect ? redirect($redirect) : redirect()->route('orders.show', $order->number)->with('ok', __('app.order_placed'));
    }
}
