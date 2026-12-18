<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = [
        'code',
        'description',
        'discount_type',
        'discount_value',
        'min_order_cents',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'min_order_cents' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function calculateDiscountCents(int $subtotalCents): int
    {
        if (! $this->is_active || $subtotalCents < $this->min_order_cents) {
            return 0;
        }

        if ($this->discount_type === 'percent') {
            return (int) round($subtotalCents * min(100, $this->discount_value) / 100);
        }

        return min($subtotalCents, $this->discount_value);
    }
}
