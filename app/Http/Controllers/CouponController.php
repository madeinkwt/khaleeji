<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\CouponBook;
use App\Models\Order;
use App\Models\PaperCoupon;
use App\Models\UserCoupon;
use App\Services\Payments;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('coupons.index', [
            'books' => CouponBook::active()->with('product')->get(),
            'mine' => $user ? $user->coupons()->with('product')->where('remaining', '>', 0)->latest()->get() : collect(),
            'addresses' => $user ? $user->addresses()->with('area')->orderByDesc('is_default')->get() : collect(),
        ]);
    }

    public function buy(Request $request, CouponBook $book)
    {
        abort_unless($book->is_active, 404);
        $user = $request->user();
        $method = $request->validate(['payment_method' => ['required', Rule::in(['wallet', ...Payments::ONLINE_METHODS])]])['payment_method'];
        $price = (float) $book->price;

        if ($method === 'wallet') {
            if ((float) $user->wallet_balance < $price) {
                return back()->with('err', __('app.wallet_insufficient'));
            }
            DB::transaction(function () use ($user, $price, $book) {
                Wallet::debit($user, $price, 'payment', ['description' => $book->tr('name')]);
                Payments::fulfil($user, 'coupon_book', ['coupon_book_id' => $book->id], 'wallet', $price);
            });

            return back()->with('ok', __('app.coupons_purchased'));
        }

        return redirect(Payments::start($user, 'coupon_book', $price, $method, ['coupon_book_id' => $book->id]));
    }

    public function redeemPaper(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('code')));
        $ok = DB::transaction(function () use ($code, $request) {
            $paper = PaperCoupon::lockForUpdate()->where('code', $code)->whereNull('redeemed_at')->first();
            if (! $paper) {
                return false;
            }
            $paper->update(['redeemed_by' => $request->user()->id, 'redeemed_at' => now()]);
            UserCoupon::create([
                'user_id' => $request->user()->id, 'product_id' => $paper->product_id,
                'total' => $paper->coupons, 'remaining' => $paper->coupons, 'source' => 'paper',
            ]);

            return true;
        });

        return back()->with($ok ? 'ok' : 'err', __($ok ? 'app.coupon_redeemed' : 'app.coupon_invalid'));
    }

    /** Spend coupons on a delivery to one of the customer's addresses. */
    public function use(Request $request, UserCoupon $coupon)
    {
        $user = $request->user();
        abort_unless($coupon->user_id === $user->id, 404);
        $data = $request->validate([
            'qty' => 'required|integer|min:1',
            'address_id' => ['required', Rule::exists('addresses', 'id')->where('user_id', $user->id)],
        ], ['address_id.required' => __('app.select_address')]);

        $order = DB::transaction(function () use ($coupon, $data, $user) {
            $coupon = UserCoupon::lockForUpdate()->with('product')->find($coupon->id);
            if ($coupon->remaining < $data['qty']) {
                return null;
            }
            $coupon->decrement('remaining', $data['qty']);
            $address = Address::with('area')->find($data['address_id']);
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
                'quantity' => $data['qty'], 'unit_price' => 0, 'total' => 0,
            ]);

            return $order;
        });

        if (! $order) {
            return back()->with('err', __('app.not_enough_coupons'));
        }

        return redirect()->route('orders.show', $order->number)->with('ok', __('app.order_placed'));
    }
}
