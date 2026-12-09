<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaperCoupon extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['redeemed_at' => 'datetime'];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
