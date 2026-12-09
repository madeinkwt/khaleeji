<?php

namespace App\Http\Controllers;

use App\Models\CouponBook;
use App\Models\UserCoupon;
use App\Services\Payments;
use App\Services\Purchases;
use Illuminate\Http\Request;
use RuntimeException;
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
        $method = $request->validate(['payment_method' => ['required', Rule::in(['wallet', ...Payments::ONLINE_METHODS])]])['payment_method'];
        try {
            $url = Purchases::buyCouponBook($request->user(), $book, $method);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        return $url ? redirect($url) : back()->with('ok', __('app.coupons_purchased'));
    }

    public function redeemPaper(Request $request)
    {
        $ok = Purchases::redeemPaper($request->user(), (string) $request->input('code'));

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

        try {
            $order = Purchases::useCoupons($user, $coupon, (int) $data['qty'], (int) $data['address_id']);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        return redirect()->route('orders.show', $order->number)->with('ok', __('app.order_placed'));
    }
}
