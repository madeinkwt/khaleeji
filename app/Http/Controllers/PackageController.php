<?php

namespace App\Http\Controllers;

use App\Models\Mosque;
use App\Models\Package;
use App\Models\Subscription;
use App\Services\Payments;
use App\Services\Purchases;
use Illuminate\Http\Request;
use RuntimeException;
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

        try {
            $url = Purchases::subscribe($user, $package, $data + ['auto_renew' => $request->boolean('auto_renew')]);
        } catch (RuntimeException $e) {
            return back()->with('err', $e->getMessage());
        }

        return $url ? redirect($url) : redirect()->route('subscriptions')->with('ok', __('app.subscription_started'));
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
