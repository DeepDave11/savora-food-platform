<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class StoreSetting extends Model
{
    public const CACHE_KEY = 'savora_store_settings_all';

    public const DEFAULTS = [
        'store_name' => ['value' => 'Savora', 'group' => 'brand', 'type' => 'string'],
        'store_subtitle' => ['value' => 'ARTISAN KITCHEN', 'group' => 'brand', 'type' => 'string'],
        'tagline' => ['value' => 'Chef-crafted bowls, blistered wood-fired pizzas, dry-aged smash burgers, and small-batch desserts prepared fresh to order.', 'group' => 'brand', 'type' => 'string'],
        'kitchen_address' => ['value' => '100 Culinary Plaza, Austin, TX', 'group' => 'brand', 'type' => 'string'],
        'hero_badge_open' => ['value' => 'Kitchen open · Preparing fresh orders in 15–25 min', 'group' => 'brand', 'type' => 'string'],
        'hero_badge_closed' => ['value' => 'Kitchen resting · Pre-order for our next open hour', 'group' => 'brand', 'type' => 'string'],
        'announcement_enabled' => ['value' => '1', 'group' => 'announcement', 'type' => 'bool'],
        'announcement_text' => ['value' => 'Fresh hourly kitchen batches! Reserve your delivery slot before popular dishes sell out.', 'group' => 'announcement', 'type' => 'string'],
        'open_hour' => ['value' => '10', 'group' => 'operations', 'type' => 'int'],
        'close_hour' => ['value' => '22', 'group' => 'operations', 'type' => 'int'],
        'low_stock_default' => ['value' => '3', 'group' => 'operations', 'type' => 'int'],
        'auto_poll_seconds' => ['value' => '20', 'group' => 'operations', 'type' => 'int'],
        'delivery_fee_cents' => ['value' => '399', 'group' => 'pricing', 'type' => 'int'],
        'free_delivery_threshold_cents' => ['value' => '3500', 'group' => 'pricing', 'type' => 'int'],
        'tax_rate_percent' => ['value' => '8', 'group' => 'pricing', 'type' => 'int'],
    ];

    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => self::flushCache());
        static::deleted(fn () => self::flushCache());
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function allCached(): array
    {
        try {
            if (! Schema::hasTable('store_settings')) {
                return array_map(fn ($meta) => self::castValue($meta['value'], $meta['type']), self::DEFAULTS);
            }
        } catch (\Throwable) {
            return array_map(fn ($meta) => self::castValue($meta['value'], $meta['type']), self::DEFAULTS);
        }

        return Cache::remember(self::CACHE_KEY, 300, function () {
            $result = [];
            foreach (self::DEFAULTS as $key => $meta) {
                $result[$key] = self::castValue($meta['value'], $meta['type']);
            }

            foreach (static::all() as $setting) {
                $result[$setting->key] = self::castValue($setting->value, $setting->type);
            }

            return $result;
        });
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = self::allCached();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function setValue(string $key, mixed $value, ?string $group = null, ?string $type = null): self
    {
        $meta = self::DEFAULTS[$key] ?? ['group' => 'general', 'type' => 'string'];
        $resolvedType = $type ?? $meta['type'];
        $storedValue = match ($resolvedType) {
            'bool' => $value ? '1' : '0',
            'json' => json_encode($value),
            default => (string) $value,
        };

        $setting = static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $storedValue,
                'group' => $group ?? $meta['group'],
                'type' => $resolvedType,
            ]
        );

        self::flushCache();

        return $setting;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        return (int) self::getValue($key, $default);
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        return (bool) self::getValue($key, $default);
    }

    private static function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($value, true),
            default => $value,
        };
    }
}
