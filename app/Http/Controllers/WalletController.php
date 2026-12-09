<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        return view('wallet.index', ['transactions' => $request->user()->walletTransactions()->latest()->paginate(30)]);
    }

    public function topup(Request $request)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:1000',
            'payment_method' => ['required', Rule::in(Payments::ONLINE_METHODS)],
        ], ['amount.min' => __('app.min_topup')]);

        return redirect(Payments::start($request->user(), 'topup', (float) $data['amount'], $data['payment_method'], []));
    }

    public function points(Request $request)
    {
        return view('wallet.points', [
            'history' => $request->user()->pointTransactions()->latest()->paginate(30),
            'earn' => (int) Setting::get('points_per_kwd'),
            'redeem' => (int) Setting::get('points_per_kwd_redeem'),
        ]);
    }
}
