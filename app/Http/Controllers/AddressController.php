<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        return view('addresses.index', ['addresses' => $request->user()->addresses()->with('area')->get()]);
    }

    public function create(Request $request)
    {
        return view('addresses.form', ['address' => new Address(['type' => 'house']), 'areas' => $this->areas(), 'return' => $request->query('return')]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validated($request);
        $first = ! $user->addresses()->exists();
        $address = $user->addresses()->create($data + ['is_default' => $first || $request->boolean('is_default')]);
        $this->syncDefault($address);
        $return = $request->input('return');

        return redirect(is_string($return) && str_starts_with($return, url('/')) ? $return : route('addresses'))->with('ok', __('app.saved'));
    }

    public function edit(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        return view('addresses.form', ['address' => $address, 'areas' => $this->areas(), 'return' => null]);
    }

    public function update(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->update($this->validated($request) + ['is_default' => $request->boolean('is_default')]);
        $this->syncDefault($address);

        return redirect()->route('addresses')->with('ok', __('app.saved'));
    }

    public function destroy(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->delete();

        return redirect()->route('addresses')->with('ok', __('app.deleted'));
    }

    private function areas()
    {
        return Area::active()->orderBy('governorate_'.app()->getLocale())->orderBy('name_'.app()->getLocale())->get()
            ->groupBy(fn ($a) => $a->tr('governorate'));
    }

    private function validated(Request $request): array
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
        ]);
    }

    private function syncDefault(Address $address): void
    {
        if ($address->is_default) {
            Address::where('user_id', $address->user_id)->where('id', '!=', $address->id)->update(['is_default' => false]);
        }
    }
}
