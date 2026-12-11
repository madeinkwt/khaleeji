<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    public const DEFAULTS = [
        'points_per_kwd' => '10',
        'points_per_kwd_redeem' => '200',
        'min_order' => '0',
        'support_phone' => '',
        'whatsapp' => '',
        'support_email' => '',
        'terms_ar' => '',
        'terms_en' => '',
        'app_store_url' => '',
        'play_store_url' => '',
    ];

    public static function get(string $key, $default = null)
    {
        $all = Cache::rememberForever('settings', fn () => static::pluck('value', 'key')->all());

        return $all[$key] ?? static::DEFAULTS[$key] ?? $default;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings');
    }
}
