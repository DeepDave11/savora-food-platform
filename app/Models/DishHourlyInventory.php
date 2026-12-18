<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DishHourlyInventory extends Model
{
    protected $fillable = [
        'dish_id',
        'inventory_date',
        'hour',
        'initial_quantity',
        'sold_quantity',
        'low_stock_threshold',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'inventory_date' => 'date:Y-m-d',
            'hour' => 'integer',
            'initial_quantity' => 'integer',
            'sold_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function dish(): BelongsTo
    {
        return $this->belongsTo(Dish::class);
    }

    public function scopeForSlot(Builder $query, string $date, int $hour): Builder
    {
        return $query->whereDate('inventory_date', $date)->where('hour', $hour);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getRemainingQuantityAttribute(): int
    {
        return max(0, $this->initial_quantity - $this->sold_quantity);
    }

    public function getIsSoldOutAttribute(): bool
    {
        return ! $this->is_active || $this->remaining_quantity <= 0;
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->is_active
            && $this->remaining_quantity > 0
            && $this->remaining_quantity <= $this->low_stock_threshold;
    }

    public function getStockStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'paused';
        }

        if ($this->remaining_quantity <= 0) {
            return 'sold_out';
        }

        if ($this->remaining_quantity <= $this->low_stock_threshold) {
            return 'low';
        }

        return 'available';
    }

    public function getHourLabelAttribute(): string
    {
        return self::formatHourWindow($this->hour);
    }

    public static function formatHourWindow(int $hour): string
    {
        $start = Carbon::createFromTime($hour % 24, 0);
        $end = Carbon::createFromTime(($hour + 1) % 24, 0);

        return $start->format('g A').' – '.$end->format('g A');
    }

    public static function formatHourShort(int $hour): string
    {
        return Carbon::createFromTime($hour % 24, 0)->format('g A');
    }

    public function toStockArray(): array
    {
        return [
            'id' => $this->id,
            'dish_id' => $this->dish_id,
            'inventory_date' => $this->inventory_date?->format('Y-m-d') ?? (string) $this->inventory_date,
            'hour' => $this->hour,
            'hour_label' => $this->hour_label,
            'initial_quantity' => $this->initial_quantity,
            'sold_quantity' => $this->sold_quantity,
            'remaining_quantity' => $this->remaining_quantity,
            'low_stock_threshold' => $this->low_stock_threshold,
            'is_active' => $this->is_active,
            'status' => $this->stock_status,
        ];
    }
}
