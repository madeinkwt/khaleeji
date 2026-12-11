<?php

namespace App\Http\Api;

use App\Models\Address;
use App\Models\Area;
use App\Models\Banner;
use App\Models\Category;
use App\Models\CouponBook;
use App\Models\Mosque;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Package;
use App\Models\Product;
use App\Models\PromoNotification;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserCoupon;

/** Turns models into the JSON shapes the mobile app reads. Text is in the request's language. */
class Present
{
    public static function money($v): float
    {
        return round((float) $v, 3);
    }

    public static function user(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'phone' => $u->phone,
            'email' => $u->email,
            'locale' => $u->locale,
            'wallet_balance' => static::money($u->wallet_balance),
            'points' => (int) $u->points,
            'profile_complete' => (bool) $u->name,
        ];
    }

    public static function category(Category $c): array
    {
        return ['id' => $c->id, 'slug' => $c->slug, 'name' => $c->tr('name'), 'icon' => $c->icon];
    }

    public static function product(Product $p): array
    {
        return [
            'id' => $p->id,
            'category_id' => $p->category_id,
            'name' => $p->tr('name'),
            'pack' => $p->tr('pack'),
            'description' => $p->tr('description'),
            'price' => static::money($p->price),
            'old_price' => $p->old_price ? static::money($p->old_price) : null,
            'image_url' => $p->imageUrl(),
            'shape' => $p->shape ?: 'carton',
            'points' => $p->points(),
            'mosque_eligible' => (bool) $p->mosque_eligible,
            'featured' => (bool) $p->is_featured,
        ];
    }

    public static function banner(Banner $b): array
    {
        return [
            'id' => $b->id, 'tag' => $b->tr('tag'), 'title' => $b->tr('title'), 'button' => $b->tr('button'),
            'link' => $b->link, 'image_url' => $b->image ? asset('storage/'.$b->image) : null,
        ];
    }

    public static function area(Area $a): array
    {
        return ['id' => $a->id, 'name' => $a->tr('name'), 'governorate' => $a->tr('governorate'), 'delivery_fee' => static::money($a->delivery_fee)];
    }

    public static function address(Address $a): array
    {
        return [
            'id' => $a->id, 'label' => $a->label, 'type' => $a->type, 'area_id' => $a->area_id,
            'area' => $a->area ? static::area($a->area) : null,
            'block' => $a->block, 'street' => $a->street, 'avenue' => $a->avenue, 'building' => $a->building,
            'floor' => $a->floor, 'apartment' => $a->apartment, 'notes' => $a->notes,
            'is_default' => (bool) $a->is_default, 'summary' => $a->summary(),
        ];
    }

    public static function mosque(Mosque $m): array
    {
        return ['id' => $m->id, 'name' => $m->tr('name'), 'area_id' => $m->area_id, 'area' => $m->area?->tr('name'), 'address' => $m->address];
    }

    public static function order(Order $o, bool $items = false): array
    {
        $data = [
            'id' => $o->id, 'number' => $o->number, 'status' => $o->status, 'status_label' => __('app.status_'.$o->status),
            'payment_method' => $o->payment_method, 'payment_status' => $o->payment_status,
            'destination' => $o->destination, 'address' => $o->address_snapshot,
            'subtotal' => static::money($o->subtotal), 'delivery_fee' => static::money($o->delivery_fee),
            'discount' => static::money($o->discount), 'total' => static::money($o->total),
            'points_earned' => (int) $o->points_earned, 'points_redeemed' => (int) $o->points_redeemed,
            'notes' => $o->notes, 'created_at' => $o->created_at?->toIso8601String(),
        ];
        if ($items) {
            $data['items'] = $o->items->map(fn ($i) => [
                'product_id' => $i->product_id, 'name' => $i->name, 'quantity' => $i->quantity,
                'unit_price' => static::money($i->unit_price), 'total' => static::money($i->total),
            ])->values();
        }

        return $data;
    }

    public static function package(Package $p): array
    {
        return [
            'id' => $p->id, 'name' => $p->tr('name'), 'description' => $p->tr('description'), 'period' => $p->period,
            'deliveries' => $p->deliveries, 'quantity_per_delivery' => $p->quantity_per_delivery,
            'price' => static::money($p->price), 'old_price' => $p->old_price ? static::money($p->old_price) : null,
            'compare_total' => ($compare = $p->compareTotal()) > 0 ? static::money($compare) : null,
            'save_percent' => $p->savePercent(),
            'mosque_eligible' => (bool) $p->mosque_eligible,
            'product' => $p->product ? static::product($p->product) : null,
        ];
    }

    public static function offer(Offer $o): array
    {
        $items = $o->activeItems();

        return [
            'id' => $o->id,
            'name' => $o->tr('name'),
            'description' => $o->tr('description'),
            'image_url' => $o->image ? asset('storage/'.$o->image) : null,
            'price' => static::money($o->bundleTotal()),
            'items' => $items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'qty' => (int) $i->quantity,
                'product' => static::product($i->product),
            ])->values(),
        ];
    }

    public static function notification(PromoNotification $n, bool $read = false): array
    {
        return [
            'id' => $n->id,
            'title' => $n->tr('title'),
            'body' => $n->tr('body'),
            'link' => $n->link,
            'read' => $read,
            'created_at' => $n->created_at?->toIso8601String(),
        ];
    }

    public static function subscription(Subscription $s): array
    {
        return [
            'id' => $s->id, 'status' => $s->status, 'auto_renew' => (bool) $s->auto_renew,
            'deliveries_left' => $s->deliveries_left, 'destination' => $s->destination,
            'starts_at' => $s->starts_at?->toDateString(), 'ends_at' => $s->ends_at?->toDateString(),
            'next_delivery_at' => $s->next_delivery_at?->toDateString(), 'price_paid' => static::money($s->price_paid),
            'package' => $s->package ? static::package($s->package) : null,
            'mosque' => $s->mosque ? static::mosque($s->mosque) : null,
            'address' => $s->address ? $s->address->summary() : null,
        ];
    }

    public static function couponBook(CouponBook $b): array
    {
        return [
            'id' => $b->id, 'name' => $b->tr('name'), 'coupons' => $b->coupons, 'bonus_coupons' => $b->bonus_coupons,
            'price' => static::money($b->price), 'product' => $b->product ? static::product($b->product) : null,
        ];
    }

    public static function userCoupon(UserCoupon $c): array
    {
        return [
            'id' => $c->id, 'total' => $c->total, 'remaining' => $c->remaining, 'source' => $c->source,
            'product' => $c->product ? static::product($c->product) : null,
        ];
    }
}
