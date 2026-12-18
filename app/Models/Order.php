<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending Review',
        'confirmed' => 'Confirmed',
        'preparing' => 'In the Kitchen',
        'out_for_delivery' => 'Out for Delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const PROGRESS_STEPS = [
        'pending',
        'confirmed',
        'preparing',
        'out_for_delivery',
        'delivered',
    ];

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'delivery_address',
        'delivery_notes',
        'fulfillment_type',
        'scheduled_date',
        'scheduled_hour',
        'stock_deducted',
        'payment_method',
        'payment_status',
        'status',
        'subtotal_cents',
        'delivery_fee_cents',
        'tax_cents',
        'discount_cents',
        'promo_code',
        'total_cents',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date:Y-m-d',
            'scheduled_hour' => 'integer',
            'stock_deducted' => 'boolean',
            'subtotal_cents' => 'integer',
            'delivery_fee_cents' => 'integer',
            'tax_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
            'confirmed' => 'bg-sky-100 text-sky-800 border-sky-200',
            'preparing' => 'bg-orange-100 text-orange-800 border-orange-200',
            'out_for_delivery' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            'delivered' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'cancelled' => 'bg-rose-100 text-rose-800 border-rose-200',
            default => 'bg-stone-100 text-stone-800 border-stone-200',
        };
    }

    public function getSlotLabelAttribute(): ?string
    {
        if (! $this->scheduled_date || $this->scheduled_hour === null) {
            return null;
        }

        $date = Carbon::parse($this->scheduled_date);
        $dayLabel = $date->isToday()
            ? 'Today'
            : ($date->isTomorrow() ? 'Tomorrow' : $date->format('D, M j'));

        return $dayLabel.' · '.DishHourlyInventory::formatHourWindow($this->scheduled_hour);
    }

    public static function formatMoney(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }
}
