<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Mosque;
use App\Models\MosqueRequest;
use Illuminate\Http\Request;

class MosqueController extends Controller
{
    public function index(Request $request)
    {
        $areas = Area::active()->whereHas('mosques', fn ($q) => $q->where('is_active', true))->orderBy('name_'.app()->getLocale())->get();
        $mosques = Mosque::active()->with('area')
            ->when($request->query('area'), fn ($q, $a) => $q->where('area_id', $a))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name_ar', 'like', "%$s%")->orWhere('name_en', 'like', "%$s%")))
            ->orderBy('name_'.app()->getLocale())->paginate(30)->withQueryString();

        return view('mosques.index', [
            'areas' => $areas, 'mosques' => $mosques, 'selected' => session('mosque_id'),
            'return' => $request->query('return', route('checkout', ['to' => 'mosque'])),
        ]);
    }

    public function select(Request $request)
    {
        $mosque = Mosque::active()->findOrFail($request->integer('mosque_id'));
        session(['mosque_id' => $mosque->id, 'destination' => 'mosque']);
        $return = $request->input('return');

        return redirect(is_string($return) && str_starts_with($return, url('/')) ? $return : route('checkout', ['to' => 'mosque']));
    }

    public function requestForm()
    {
        return view('mosques.request', ['areas' => Area::active()->orderBy('name_'.app()->getLocale())->get()]);
    }

    public function storeRequest(Request $request)
    {
        $data = $request->validate([
            'mosque_name' => 'required|string|max:150',
            'area_id' => 'required|exists:areas,id',
            'block' => 'nullable|string|max:20',
            'street' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);
        MosqueRequest::create($data + ['user_id' => $request->user()->id]);

        return redirect()->route('mosques')->with('ok', __('app.request_sent'));
    }
}
