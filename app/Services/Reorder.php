<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Collection;

/** Lines from a past order that can still be added to the cart. */
class Reorder
{
    /** @return Collection<int, array{product: Product, qty: int}> */
    public static function lines(Order $order): Collection
    {
        $order->loadMissing('items.product');

        return $order->items
            ->filter(fn ($item) => $item->product && $item->product->is_active && $item->quantity > 0)
            ->map(fn ($item) => ['product' => $item->product, 'qty' => (int) $item->quantity])
            ->values();
    }
}
