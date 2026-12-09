<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    public const STATUSES = ['pending', 'confirmed', 'out_for_delivery', 'delivered', 'cancelled'];

    protected $casts = ['subtotal' => 'decimal:3', 'delivery_fee' => 'decimal:3', 'discount' => 'decimal:3',
        'total' => 'decimal:3', 'delivery_date' => 'date'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function address(): BelongsTo { return $this->belongsTo(Address::class); }
    public function mosque(): BelongsTo { return $this->belongsTo(Mosque::class); }
}
