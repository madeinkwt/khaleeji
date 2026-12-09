<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WalletTransaction extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:3', 'balance_after' => 'decimal:3'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
