<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Package extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['price' => 'decimal:3', 'old_price' => 'decimal:3', 'is_active' => 'boolean', 'mosque_eligible' => 'boolean'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    /** What the same deliveries would cost bought one by one. */
    public function compareTotal(): float
    {
        $unit = (float) ($this->product?->price ?? 0);
        if ($unit <= 0) {
            return 0;
        }

        return round($unit * $this->quantity_per_delivery * $this->deliveries, 3);
    }

    /** Whole percent saved versus buying the items separately, or null when there is no saving. */
    public function savePercent(): ?int
    {
        $compare = $this->compareTotal();
        $price = (float) $this->price;
        if ($compare <= 0 || $price >= $compare) {
            return null;
        }
        $percent = (int) round((($compare - $price) / $compare) * 100);

        return $percent >= 1 ? $percent : null;
    }
}
