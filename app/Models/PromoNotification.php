<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoNotification extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function reads(): HasMany
    {
        return $this->hasMany(NotificationRead::class);
    }

    /** Active promos whose schedule includes now. */
    public function scopeVisible($q)
    {
        $now = now();

        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderBy('sort')
            ->orderByDesc('id');
    }
}
