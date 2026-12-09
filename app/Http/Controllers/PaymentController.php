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
