<?php

namespace App\Models;

use App\Models\Concerns\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Address extends Model
{
    use Bilingual;

    protected $guarded = ['id'];

    protected $casts = ['is_default' => 'boolean'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function area(): BelongsTo { return $this->belongsTo(Area::class); }

    public function summary(): string
    {
        $parts = [
            $this->area?->tr('name'),
            __('app.block').' '.$this->block,
            __('app.street').' '.$this->street,
            $this->avenue ? __('app.avenue').' '.$this->avenue : null,
            __('app.building').' '.$this->building,
            $this->floor ? __('app.floor').' '.$this->floor : null,
            $this->apartment ? __('app.apartment').' '.$this->apartment : null,
        ];

        return implode('، ', array_filter($parts));
    }
}
