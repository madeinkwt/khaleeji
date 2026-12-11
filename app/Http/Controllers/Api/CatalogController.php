<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Present;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Mosque;
use App\Models\Offer;
use App\Models\Package;
use App\Models\Product;
use App\Models\PromoNotification;
use App\Models\Setting;
use App\Services\Inbox;
use App\Services\Otp;
use App\Services\Reorder;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /** Everything the home screen needs in one call. A bearer token adds the customer's own strip. */
    public function home(Request $request)
    {
        $user = $request->user('sanctum');
        $orders = $user
            ? $user->orders()->with('items.product')->where('status', '!=', 'cancelled')->latest()->take(5)->get()
            : collect();

        return response()->json([
            'banners' => Banner::active()->get()->map(fn ($b) => Present::banner($b)),
            'categories' => Category::active()->get()->map(fn ($c) => Present::category($c)),
            'featured' => Product::active()->where('is_featured', true)->take(10)->get()->map(fn ($p) => Present::product($p)),
            'offers' => Offer::active()->with('items.product')->get()->map(fn ($o) => Present::offer($o))->values(),
            'packages' => Package::active()->with('product')->get()->map(fn ($p) => Present::package($p))->values(),
            'contact' => [
                'phone' => (string) Setting::get('support_phone'),
                'whatsapp' => (string) Setting::get('whatsapp'),
                'email' => (string) Setting::get('support_email'),
            ],
            'wallet' => $user ? ['balance' => Present::money($user->wallet_balance), 'points' => (int) $user->points] : null,
            'recent_orders' => $orders->map(fn ($o) => [
                'number' => $o->number,
                'status' => $o->status,
                'status_label' => __('app.status_'.$o->status),
                'total' => Present::money($o->total),
                'created_at' => $o->created_at?->toIso8601String(),
                'summary' => $o->items->pluck('name')->take(3)->implode(' · '),
                'can_reorder' => Reorder::lines($o)->isNotEmpty(),
            ])->values(),
            'unread_notifications' => $user ? Inbox::unread($user) : 0,
        ]);
    }

    public function notifications(Request $request)
    {
        $user = $request->user('sanctum');
        $read = Inbox::readIds($user);

        return response()->json([
            'unread' => $user ? Inbox::unread($user) : 0,
            'data' => Inbox::visible()->map(fn ($n) => Present::notification($n, in_array($n->id, $read, true)))->values(),
        ]);
    }

    public function readNotifications(Request $request)
    {
        Inbox::markAll($request->user());

        return response()->json(['unread' => 0]);
    }

    public function readNotification(Request $request, PromoNotification $notification)
    {
        abort_unless($notification->is_active, 404);
        Inbox::mark($request->user(), [$notification->id]);

        return response()->json(['unread' => Inbox::unread($request->user())]);
    }

    public function terms()
    {
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';

        return response()->json([
            'title' => __('app.terms'),
            'body' => (string) Setting::get('terms_'.$locale),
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
            'support_email' => Setting::get('support_email'),
            'payment_methods' => ['wallet', 'knet', 'card', 'apple_pay'],
            'otp_demo' => Otp::demo(),
            'otp_provider' => Otp::provider(),
            'otp_channels' => Otp::channels(),
            'otp_length' => Otp::demo() ? 4 : Otp::length(),
            'otp_resend_after' => Otp::resendSeconds(),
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
