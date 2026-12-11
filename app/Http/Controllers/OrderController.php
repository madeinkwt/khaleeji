<?php

namespace App\Http\Controllers;

use App\Services\Cart;
use App\Services\Reorder;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return view('orders.index', [
            'orders' => $request->user()->orders()->withCount('items')->latest()->paginate(20),
        ]);
    }

    public function show(Request $request, string $number)
    {
        $order = $request->user()->orders()->with(['items', 'mosque.area'])->where('number', $number)->firstOrFail();

        return view('orders.show', compact('order'));
    }

    public function reorder(Request $request, string $number)
    {
        $order = $request->user()->orders()->where('number', $number)->firstOrFail();
        $lines = Reorder::lines($order);
        if ($lines->isEmpty()) {
            return back()->with('err', __('app.reorder_unavailable'));
        }
        foreach ($lines as $line) {
            Cart::add($line['product']->id, $line['qty']);
        }

        return redirect()->route('cart')->with('ok', __('app.reordered'));
    }
}
