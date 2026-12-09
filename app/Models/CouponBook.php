<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CouponBook extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['price' => 'decimal:3', 'is_active' => 'boolean'];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }

    public function scopeActive($q) { return $q->where('is_active', true); }
}
