<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/** Session cart: product id => quantity. */
class Cart
{
    public static function items(): array
    {
        return session('cart', []);
    }

    public static function set(int $productId, int $qty): void
    {
        $cart = static::items();
        if ($qty <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = min($qty, 999);
        }
        session(['cart' => $cart]);
    }

    public static function add(int $productId, int $qty = 1): void
    {
        static::set($productId, (static::items()[$productId] ?? 0) + $qty);
    }

    public static function clear(): void
    {
        session()->forget('cart');
    }

    public static function count(): int
    {
        return array_sum(static::items());
    }

    /** @return Collection<int, object{product: Product, qty: int, total: float}> */
    public static function lines(bool $mosqueOnly = false): Collection
    {
        $items = static::items();
        $products = Product::active()->whereIn('id', array_keys($items))
            ->when($mosqueOnly, fn ($q) => $q->where('mosque_eligible', true))
            ->get();

        return $products->map(fn (Product $p) => (object) [
            'product' => $p,
            'qty' => $items[$p->id],
            'total' => round((float) $p->price * $items[$p->id], 3),
        ])->values();
    }

    public static function subtotal(bool $mosqueOnly = false): float
    {
        return round(static::lines($mosqueOnly)->sum('total'), 3);
    }
}
