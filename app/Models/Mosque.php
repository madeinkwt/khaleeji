<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mosque extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function area(): BelongsTo { return $this->belongsTo(Area::class); }

    public function scopeActive($q) { return $q->where('is_active', true); }
}
