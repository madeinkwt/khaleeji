<?php

namespace App\Http\Controllers;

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
}
