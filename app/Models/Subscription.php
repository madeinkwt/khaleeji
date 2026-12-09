<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['auto_renew' => 'boolean', 'starts_at' => 'date', 'ends_at' => 'date',
        'next_delivery_at' => 'date', 'price_paid' => 'decimal:3'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function package(): BelongsTo { return $this->belongsTo(Package::class); }
    public function address(): BelongsTo { return $this->belongsTo(Address::class); }
    public function mosque(): BelongsTo { return $this->belongsTo(Mosque::class); }
}
