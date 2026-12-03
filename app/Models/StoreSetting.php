<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class StoreSetting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = Cache::rememberForever('store_setting:'.$key, fn () => static::query()->where('key', $key)->first());

        if (! $setting) {
            return $default;
        }

        return match ($setting->type) {
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOL),
            'integer' => (int) $setting->value,
            'decimal' => (float) $setting->value,
            'json' => json_decode($setting->value ?? 'null', true),
            default => $setting->value,
        };
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'string'): void
    {
        $stored = is_array($value) ? json_encode($value) : (string) $value;

        static::updateOrCreate(
            ['key' => $key],
            ['group' => $group, 'value' => $stored, 'type' => $type],
        );

        Cache::forget('store_setting:'.$key);
    }

    protected static function booted(): void
    {
        static::saved(fn (self $setting) => Cache::forget('store_setting:'.$setting->key));
        static::deleted(fn (self $setting) => Cache::forget('store_setting:'.$setting->key));
    }
}
