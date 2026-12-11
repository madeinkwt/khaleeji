<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Offer extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function items(): HasMany
    {
        return $this->hasMany(OfferItem::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    /** Items whose product can still be ordered. */
    public function activeItems(): Collection
    {
        $this->loadMissing('items.product');

        return $this->items->filter(fn (OfferItem $item) => $item->product && $item->product->is_active)->values();
    }

    /** Sum of the active items at their current prices. */
    public function bundleTotal(): float
    {
        return round($this->activeItems()->sum(fn (OfferItem $item) => (float) $item->product->price * $item->quantity), 3);
    }
}
