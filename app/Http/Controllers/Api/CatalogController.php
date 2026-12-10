<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Present;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Mosque;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Otp;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /** Everything the home screen needs in one call. */
    public function home()
    {
        return response()->json([
            'banners' => Banner::active()->get()->map(fn ($b) => Present::banner($b)),
            'categories' => Category::active()->get()->map(fn ($c) => Present::category($c)),
            'featured' => Product::active()->where('is_featured', true)->take(10)->get()->map(fn ($p) => Present::product($p)),
        ]);
    }

    public function config()
    {
        return response()->json([
            'currency' => 'KWD',
            'points_per_kwd' => (int) Setting::get('points_per_kwd'),
            'points_per_kwd_redeem' => (int) Setting::get('points_per_kwd_redeem'),
            'min_order' => Present::money(Setting::get('min_order')),
            'support_phone' => Setting::get('support_phone'),
            'whatsapp' => Setting::get('whatsapp'),
            'payment_methods' => ['wallet', 'knet', 'card', 'apple_pay'],
            'otp_demo' => (bool) config('khaleeji.otp_demo'),
            'otp_channels' => Otp::channels(),
            'payment_done_path' => '/pay/app/',
        ]);
    }

    public function products(Request $request)
    {
        $products = Product::active()
            ->when($request->query('category'), fn ($q, $c) => $q->whereHas('category', fn ($w) => $w->where('slug', $c)->orWhere('id', $c)))
            ->when($request->boolean('mosque'), fn ($q) => $q->where('mosque_eligible', true))
            ->get();

        return response()->json(['data' => $products->map(fn ($p) => Present::product($p))]);
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);

        return response()->json(['data' => Present::product($product)]);
    }

    public function areas()
    {
        $areas = Area::active()->orderBy('governorate_'.app()->getLocale())->orderBy('name_'.app()->getLocale())->get();

        return response()->json(['data' => $areas->map(fn ($a) => Present::area($a))]);
    }

    public function mosques(Request $request)
    {
        $mosques = Mosque::active()->with('area')
            ->when($request->query('area_id'), fn ($q, $a) => $q->where('area_id', $a))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name_ar', 'like', "%$s%")->orWhere('name_en', 'like', "%$s%")))
            ->orderBy('name_'.app()->getLocale())->paginate(30);

        return response()->json([
            'data' => collect($mosques->items())->map(fn ($m) => Present::mosque($m)),
            'meta' => ['current_page' => $mosques->currentPage(), 'last_page' => $mosques->lastPage(), 'total' => $mosques->total()],
        ]);
    }

    public function faq()
    {
        return response()->json(['data' => Faq::active()->get()->map(fn ($f) => ['id' => $f->id, 'question' => $f->tr('question'), 'answer' => $f->tr('answer')])]);
    }
}
