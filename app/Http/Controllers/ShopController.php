<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Certification;
use App\Models\Faq;
use App\Models\Offer;
use App\Models\Package;
use App\Models\Product;
use App\Models\Setting;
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
            'packages' => Package::active()->with('product')->take(3)->get(),
            'faqs' => Faq::active()->take(4)->get(),
            'certifications' => Certification::active()->get(),
            'earn' => (int) Setting::get('points_per_kwd'),
            'redeem' => (int) Setting::get('points_per_kwd_redeem'),
            'contact' => $this->contact(),
            'appStore' => (string) Setting::get('app_store_url'),
            'playStore' => (string) Setting::get('play_store_url'),
        ]);
    }

    public function home()
    {
        $user = auth()->user();

        return view('shop.home', [
            'banners' => Banner::active()->get(),
            'featured' => Product::active()->where('is_featured', true)->take(10)->get(),
            'categories' => Category::active()->get(),
            'offers' => Offer::active()->with('items.product')->get(),
            'packages' => Package::active()->with('product')->take(8)->get(),
            'recentOrders' => $user
                ? $user->orders()->with('items')->where('status', '!=', 'cancelled')->latest()->take(5)->get()
                : collect(),
            'contact' => $this->contact(),
        ]);
    }

    public function offers()
    {
        $category = Category::active()->where('slug', 'offers')->first();

        return view('shop.offers', [
            'offers' => Offer::active()->with('items.product')->get(),
            'products' => $category ? Product::active()->where('category_id', $category->id)->get() : collect(),
        ]);
    }

    public function addOffer(Offer $offer)
    {
        abort_unless($offer->is_active, 404);
        $added = 0;
        foreach ($offer->activeItems() as $item) {
            Cart::add($item->product_id, $item->quantity);
            $added += $item->quantity;
        }
        if ($added === 0) {
            return back()->with('err', __('app.reorder_unavailable'));
        }

        return back()->with('ok', __('app.bundle_added'));
    }

    private function contact(): array
    {
        return [
            'phone' => (string) Setting::get('support_phone'),
            'whatsapp' => (string) Setting::get('whatsapp'),
            'email' => (string) Setting::get('support_email'),
        ];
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
