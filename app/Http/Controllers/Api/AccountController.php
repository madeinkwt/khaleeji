<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Present;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\MosqueRequest;
use App\Models\Setting;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function me(Request $request)
    {
        return response()->json(['data' => Present::user($request->user())]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:80',
            'email' => 'sometimes|nullable|email|max:120',
            'locale' => ['sometimes', Rule::in(['ar', 'en'])],
        ]);
        $request->user()->update($data);

        return response()->json(['data' => Present::user($request->user()->fresh())]);
    }

    public function addresses(Request $request)
    {
        $list = $request->user()->addresses()->with('area')->orderByDesc('is_default')->latest()->get();

        return response()->json(['data' => $list->map(fn ($a) => Present::address($a))]);
    }

    public function storeAddress(Request $request)
    {
        $address = $request->user()->addresses()->create($this->addressData($request));
        $this->syncDefault($address);

        return response()->json(['data' => Present::address($address->fresh('area'))], 201);
    }

    public function updateAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->update($this->addressData($request));
        $this->syncDefault($address);

        return response()->json(['data' => Present::address($address->fresh('area'))]);
    }

    public function destroyAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->delete();

        return response()->json(['ok' => true]);
    }

    public function requestMosque(Request $request)
    {
        $data = $request->validate([
            'mosque_name' => 'required|string|max:150',
            'area_id' => 'required|exists:areas,id',
            'block' => 'nullable|string|max:20',
            'street' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);
        MosqueRequest::create($data + ['user_id' => $request->user()->id]);

        return response()->json(['message' => __('app.request_sent')], 201);
    }

    public function wallet(Request $request)
    {
        $tx = $request->user()->walletTransactions()->latest()->paginate(30);

        return response()->json([
            'balance' => Present::money($request->user()->wallet_balance),
            'note' => __('app.wallet_note'),
            'data' => collect($tx->items())->map(fn ($t) => [
                'id' => $t->id, 'type' => $t->type, 'label' => __('app.tx_'.$t->type), 'amount' => Present::money($t->amount),
                'balance_after' => Present::money($t->balance_after), 'description' => $t->description,
                'created_at' => $t->created_at?->toIso8601String(),
            ]),
            'meta' => ['current_page' => $tx->currentPage(), 'last_page' => $tx->lastPage()],
        ]);
    }

    public function topup(Request $request)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:1000',
            'payment_method' => ['required', Rule::in(Payments::ONLINE_METHODS)],
        ], ['amount.min' => __('app.min_topup')]);

        return response()->json(['payment_url' => Payments::start($request->user(), 'topup', (float) $data['amount'], $data['payment_method'], [], 'app')]);
    }

    public function points(Request $request)
    {
        $history = $request->user()->pointTransactions()->latest()->paginate(30);

        return response()->json([
            'points' => (int) $request->user()->points,
            'points_per_kwd' => (int) Setting::get('points_per_kwd'),
            'points_per_kwd_redeem' => (int) Setting::get('points_per_kwd_redeem'),
            'data' => collect($history->items())->map(fn ($p) => [
                'id' => $p->id, 'points' => $p->points, 'reason' => $p->reason, 'label' => __('app.pt_'.$p->reason),
                'reference' => $p->reference, 'created_at' => $p->created_at?->toIso8601String(),
            ]),
            'meta' => ['current_page' => $history->currentPage(), 'last_page' => $history->lastPage()],
        ]);
    }

    private function addressData(Request $request): array
    {
        return $request->validate([
            'label' => 'nullable|string|max:50',
            'type' => ['required', Rule::in(['house', 'apartment', 'office'])],
            'area_id' => 'required|exists:areas,id',
            'block' => 'required|string|max:20',
            'street' => 'required|string|max:100',
            'avenue' => 'nullable|string|max:50',
            'building' => 'required|string|max:50',
            'floor' => 'nullable|string|max:20',
            'apartment' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:300',
            'is_default' => 'nullable|boolean',
        ]);
    }

    private function syncDefault(Address $address): void
    {
        $others = Address::where('user_id', $address->user_id)->where('id', '!=', $address->id);
        if ($address->is_default) {
            $others->update(['is_default' => false]);
        } elseif (! $others->where('is_default', true)->exists()) {
            $address->update(['is_default' => true]);
        }
    }
}
