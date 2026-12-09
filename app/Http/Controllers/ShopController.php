<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function landing()
    {
        if (auth()->check() && ! request()->has('preview')) {
            return redirect()->route('home');
        }

        return view('landing', [
            'featured' => Product::active()->where('is_featured', true)->take(4)->get(),
            'packages' => \App\Models\Package::active()->with('product')->take(3)->get(),
            'faqs' => \App\Models\Faq::active()->take(4)->get(),
            'earn' => (int) \App\Models\Setting::get('points_per_kwd'),
            'redeem' => (int) \App\Models\Setting::get('points_per_kwd_redeem'),
        ]);
    }

    public function home()
    {
        return view('shop.home', [
            'banners' => Banner::active()->get(),
            'featured' => Product::active()->where('is_featured', true)->take(10)->get(),
            'categories' => Category::active()->get(),
        ]);
    }

    public function shop(Request $request)
    {
        $categories = Category::active()->get();
        $forMosque = $request->query('for') === 'mosque';
        $category = $categories->firstWhere('slug', $request->query('category'));
        if ($forMosque) {
            session(['destination' => 'mosque']);
        }

        $products = Product::active()
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($forMosque, fn ($q) => $q->where('mosque_eligible', true))
            ->get();

        return view('shop.index', compact('categories', 'category', 'products', 'forMosque'));
    }

    public function setCart(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|integer|exists:products,id', 'qty' => 'required|integer|min:0|max:999']);
        Cart::set($data['product_id'], $data['qty']);

        if ($request->expectsJson()) {
            return response()->json(['count' => Cart::count(), 'subtotal' => money(Cart::subtotal())]);
        }

        return back();
    }

    public function cart()
    {
        return view('shop.cart', ['lines' => Cart::lines(), 'subtotal' => Cart::subtotal()]);
    }
}
