<?php

namespace App\Http\Controllers;

use App\Models\Mosque;
use App\Models\Package;
use App\Models\Subscription;
use App\Services\Payments;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PackageController extends Controller
{
    public function index()
    {
        return view('packages.index', ['packages' => Package::active()->with('product')->get()]);
    }

    public function show(Request $request, Package $package)
    {
        abort_unless($package->is_active, 404);
        $user = $request->user();
        $destination = $request->query('to') === 'mosque' && $package->mosque_eligible ? 'mosque' : 'home';

        return view('packages.show', [
            'package' => $package->load('product'),
            'destination' => $destination,
            'addresses' => $user->addresses()->with('area')->orderByDesc('is_default')->get(),
            'mosque' => session('mosque_id') ? Mosque::with('area')->find(session('mosque_id')) : null,
        ]);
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

        $payload = [
            'package_id' => $package->id,
            'destination' => $data['destination'],
            'address_id' => $data['destination'] === 'home' ? $data['address_id'] : null,
            'mosque_id' => $data['destination'] === 'mosque' ? $data['mosque_id'] : null,
            'auto_renew' => $request->boolean('auto_renew'),
        ];
        $price = (float) $package->price;

        if ($data['payment_method'] === 'wallet') {
            if ((float) $user->wallet_balance < $price) {
                return back()->with('err', __('app.wallet_insufficient'));
            }
            DB::transaction(function () use ($user, $price, $payload, $package) {
                Wallet::debit($user, $price, 'payment', ['description' => $package->tr('name')]);
                Payments::fulfil($user, 'subscription', $payload, 'wallet', $price);
            });

            return redirect()->route('subscriptions')->with('ok', __('app.subscription_started'));
        }

        return redirect(Payments::start($user, 'subscription', $price, $data['payment_method'], $payload));
    }

    public function mine(Request $request)
    {
        return view('packages.mine', [
            'subscriptions' => $request->user()->subscriptions()->with(['package.product', 'mosque', 'address.area'])->latest()->get(),
        ]);
    }

    public function toggleRenew(Request $request, Subscription $subscription)
    {
        abort_unless($subscription->user_id === $request->user()->id, 404);
        $subscription->update(['auto_renew' => ! $subscription->auto_renew]);

        return back()->with('ok', __('app.saved'));
    }
}
