<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['delivery_fee' => 'decimal:3', 'is_active' => 'boolean'];

    public function mosques(): HasMany { return $this->hasMany(Mosque::class); }

    public function scopeActive($q) { return $q->where('is_active', true); }
}
