<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['price' => 'decimal:3', 'old_price' => 'decimal:3', 'is_active' => 'boolean',
        'is_featured' => 'boolean', 'mosque_eligible' => 'boolean'];

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }

    public function scopeActive($q) { return $q->where('is_active', true)->orderBy('sort'); }

    /** Loyalty points earned when buying one unit. */
    public function points(): int
    {
        return \App\Services\Loyalty::pointsFor((float) $this->price);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }
}
