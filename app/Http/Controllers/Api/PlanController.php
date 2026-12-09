<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Present;
use App\Http\Controllers\Controller;
use App\Models\CouponBook;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\UserCoupon;
use App\Services\Payments;
use App\Services\Purchases;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Packages, subscriptions and coupon books. */
class PlanController extends Controller
{
    public function packages()
    {
        return response()->json(['data' => Package::active()->with('product')->get()->map(fn ($p) => Present::package($p))]);
    }

    public function subscribe(Request $request, Package $package)
    {
        abort_unless($package->is_active, 404);
        $user = $request->user();
        $data = $request->validate([
            'destination' => ['required', Rule::in($package->mosque_eligible ? ['home', 'mosque'] : ['home'])],
            'address_id' => ['required_if:destination,home', 'nullable', Rule::exists('addresses', 'id')->where('user_id', $user->id)],
            'mosque_id' => 'required_if:destination,mosque|nullable|exists:mosques,id',
            'payment_method' => ['required', Rule::in(['wallet', ...Payments::ONLINE_METHODS])],
            'auto_renew' => 'nullable|boolean',
        ], ['address_id.required_if' => __('app.select_address'), 'mosque_id.required_if' => __('app.select_mosque')]);

        return $this->respond(fn () => Purchases::subscribe($user, $package, $data, 'app'), __('app.subscription_started'));
    }

    public function subscriptions(Request $request)
    {
        $subs = $request->user()->subscriptions()->with(['package.product', 'mosque', 'address.area'])->latest()->get();

        return response()->json(['data' => $subs->map(fn ($s) => Present::subscription($s))]);
    }

    public function toggleRenew(Request $request, Subscription $subscription)
    {
        abort_unless($subscription->user_id === $request->user()->id, 404);
        $subscription->update(['auto_renew' => ! $subscription->auto_renew]);

        return response()->json(['data' => Present::subscription($subscription->fresh(['package.product', 'mosque', 'address.area']))]);
    }

    public function couponBooks()
    {
        return response()->json(['data' => CouponBook::active()->with('product')->get()->map(fn ($b) => Present::couponBook($b))]);
    }

    public function myCoupons(Request $request)
    {
        $list = $request->user()->coupons()->with('product')->where('remaining', '>', 0)->latest()->get();

        return response()->json(['data' => $list->map(fn ($c) => Present::userCoupon($c))]);
    }

    public function buyBook(Request $request, CouponBook $book)
    {
        abort_unless($book->is_active, 404);
        $method = $request->validate(['payment_method' => ['required', Rule::in(['wallet', ...Payments::ONLINE_METHODS])]])['payment_method'];

        return $this->respond(fn () => Purchases::buyCouponBook($request->user(), $book, $method, 'app'), __('app.coupons_purchased'));
    }

    public function redeemPaper(Request $request)
    {
        $request->validate(['code' => 'required|string|max:40']);
        $ok = Purchases::redeemPaper($request->user(), $request->input('code'));

        return response()->json(['message' => __($ok ? 'app.coupon_redeemed' : 'app.coupon_invalid')], $ok ? 200 : 422);
    }

    public function useCoupons(Request $request, UserCoupon $coupon)
    {
        abort_unless($coupon->user_id === $request->user()->id, 404);
        $data = $request->validate(['qty' => 'required|integer|min:1', 'address_id' => 'required|integer']);
        try {
            $order = Purchases::useCoupons($request->user(), $coupon, (int) $data['qty'], (int) $data['address_id']);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['order' => Present::order($order->refresh()->load('items'), true)], 201);
    }

    /** Wallet purchases finish at once; online ones return a payment page for the app to open. */
    private function respond(callable $buy, string $done)
    {
        try {
            $url = $buy();
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($url ? ['payment_url' => $url] : ['message' => $done, 'payment_url' => null], 201);
    }
}
