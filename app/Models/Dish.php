<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dish extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'subtitle',
        'description',
        'price_cents',
        'compare_at_cents',
        'image_url',
        'prep_time_minutes',
        'calories',
        'dietary_tags',
        'is_featured',
        'is_available',
        'rating',
        'reviews_count',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'compare_at_cents' => 'integer',
            'prep_time_minutes' => 'integer',
            'calories' => 'integer',
            'dietary_tags' => 'array',
            'is_featured' => 'boolean',
            'is_available' => 'boolean',
            'rating' => 'float',
            'reviews_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function hourlyInventories(): HasMany
    {
        return $this->hasMany(DishHourlyInventory::class);
    }

    public function inventoryForSlot(string $date, int $hour): ?DishHourlyInventory
    {
        return $this->hourlyInventories()
            ->whereDate('inventory_date', $date)
            ->where('hour', $hour)
            ->first();
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getFormattedPriceAttribute(): string
    {
        return '$'.number_format($this->price_cents / 100, 2);
    }

    public function getFormattedCompareAtAttribute(): ?string
    {
        if (! $this->compare_at_cents || $this->compare_at_cents <= $this->price_cents) {
            return null;
        }

        return '$'.number_format($this->compare_at_cents / 100, 2);
    }
}
