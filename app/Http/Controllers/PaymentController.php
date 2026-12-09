<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /** Simulated KNET / card / Apple Pay page, used until a real gateway is connected. */
    public function demo(Request $request, string $uuid)
    {
        $payment = Payment::where('uuid', $uuid)->where('user_id', $request->user()->id)->firstOrFail();
        if ($payment->status !== 'pending') {
            return $this->finish($payment);
        }

        return view('pay.demo', compact('payment'));
    }

    public function demoComplete(Request $request, string $uuid)
    {
        abort_unless(config('khaleeji.payment_gateway') === 'demo', 404);
        $payment = Payment::where('uuid', $uuid)->where('user_id', $request->user()->id)->firstOrFail();
        if ($request->input('result') === 'paid') {
            Payments::succeed($payment, 'DEMO-'.strtoupper(substr($uuid, 0, 8)));
        } else {
            Payments::fail($payment);
        }

        return $this->finish($payment->fresh());
    }

    /**
     * Payment page opened by the mobile app in a web view. The random payment
     * UUID is the only key, so these pages need no web login. When done we
     * land on /pay/app/{uuid}/done, which the app watches for and closes.
     */
    public function appDemo(string $uuid)
    {
        $payment = Payment::where('uuid', $uuid)->where('channel', 'app')->firstOrFail();
        if ($payment->status !== 'pending') {
            return redirect()->route('pay.app.done', $payment->uuid);
        }

        return view('pay.demo', compact('payment'));
    }

    public function appDemoComplete(Request $request, string $uuid)
    {
        abort_unless(config('khaleeji.payment_gateway') === 'demo', 404);
        $payment = Payment::where('uuid', $uuid)->where('channel', 'app')->firstOrFail();
        if ($request->input('result') === 'paid') {
            Payments::succeed($payment, 'DEMO-'.strtoupper(substr($uuid, 0, 8)));
        } else {
            Payments::fail($payment);
        }

        return redirect()->route('pay.app.done', $payment->uuid);
    }

    public function appDone(string $uuid)
    {
        $payment = Payment::where('uuid', $uuid)->where('channel', 'app')->firstOrFail();

        return view('pay.done', ['ok' => $payment->status === 'paid', 'payment' => $payment]);
    }

    private function finish(Payment $payment)
    {
        $ok = $payment->status === 'paid';
        $flash = [$ok ? 'ok' : 'err' => __($ok ? 'app.pay_success' : 'app.pay_failed')];

        return match ($payment->purpose) {
            'order' => redirect()->route('orders.show', Order::find($payment->payload['order_id'])->number)->with($flash),
            'topup' => redirect()->route('wallet')->with($flash),
            'subscription' => redirect()->route($ok ? 'subscriptions' : 'packages')->with($flash),
            'coupon_book' => redirect()->route('coupons')->with($flash),
            default => redirect()->route('home')->with($flash),
        };
    }
}
