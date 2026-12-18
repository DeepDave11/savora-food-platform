<?php

namespace App\Services;

use App\Models\Dish;
use App\Models\DishHourlyInventory;
use App\Models\PromoCode;
use App\Models\StoreSetting;

class CartService
{
    private const CART_KEY = 'savora_cart';
    private const PROMO_KEY = 'savora_promo';
    private const FULFILLMENT_KEY = 'savora_fulfillment';
    private const SLOT_DATE_KEY = 'savora_slot_date';
    private const SLOT_HOUR_KEY = 'savora_slot_hour';

    public function __construct(private readonly InventoryService $inventory) {}

    public function getDeliveryFeeCents(): int
    {
        return StoreSetting::getInt('delivery_fee_cents', 399);
    }

    public function getFreeDeliveryThresholdCents(): int
    {
        return StoreSetting::getInt('free_delivery_threshold_cents', 3500);
    }

    public function getTaxRate(): float
    {
        return StoreSetting::getInt('tax_rate_percent', 8) / 100;
    }

    public function getTaxRatePercent(): int
    {
        return StoreSetting::getInt('tax_rate_percent', 8);
    }

    public function setSlot(string $date, int $hour): array
    {
        $normalized = $this->inventory->normalizeSlot($date, $hour);
        session()->put(self::SLOT_DATE_KEY, $normalized['date']);
        session()->put(self::SLOT_HOUR_KEY, $normalized['hour']);

        return $normalized;
    }

    public function getSlot(): array
    {
        $date = session()->get(self::SLOT_DATE_KEY);
        $hour = session()->has(self::SLOT_HOUR_KEY) ? (int) session()->get(self::SLOT_HOUR_KEY) : null;

        return $this->inventory->normalizeSlot($date, $hour);
    }

    public function add(Dish $dish, int $quantity = 1, ?string $notes = null): array
    {
        $slot = $this->getSlot();
        $stockMap = $this->inventory->getDishStockMap($slot['date'], $slot['hour'], [$dish->id]);
        $stock = $stockMap[$dish->id] ?? null;
        $remaining = $stock ? (int) $stock['remaining_quantity'] : 0;

        if (! $dish->is_available || ! $stock || ! $stock['is_active'] || $remaining <= 0) {
            return [
                'ok' => false,
                'message' => "{$dish->name} is sold out for ".DishHourlyInventory::formatHourWindow($slot['hour']).'.',
                'cart' => $this->summary(),
            ];
        }

        $cart = session()->get(self::CART_KEY, []);
        $id = (string) $dish->id;
        $existingQty = (int) ($cart[$id]['quantity'] ?? 0);
        $requestedTotal = $existingQty + max(1, min(25, $quantity));
        $cappedQty = min(25, $remaining, $requestedTotal);

        if ($cappedQty <= $existingQty) {
            return [
                'ok' => false,
                'message' => "Only {$remaining} left for {$dish->name} in this hour (already in your bag).",
                'cart' => $this->summary(),
            ];
        }

        $cart[$id] = [
            'quantity' => $cappedQty,
            'notes' => ($notes !== null && trim($notes) !== '')
                ? trim($notes)
                : ($cart[$id]['notes'] ?? null),
        ];

        session()->put(self::CART_KEY, $cart);

        $wasCapped = $cappedQty < $requestedTotal;
        $message = $wasCapped
            ? "Added max available ({$remaining} in stock) of {$dish->name}."
            : "{$dish->name} added to your bag.";

        return [
            'ok' => true,
            'message' => $message,
            'cart' => $this->summary(),
        ];
    }

    public function updateQuantity(int $dishId, int $quantity, ?string $notes = null): array
    {
        $cart = session()->get(self::CART_KEY, []);
        $id = (string) $dishId;

        if ($quantity <= 0) {
            unset($cart[$id]);
        } elseif (isset($cart[$id])) {
            $slot = $this->getSlot();
            $stockMap = $this->inventory->getDishStockMap($slot['date'], $slot['hour'], [$dishId]);
            $stock = $stockMap[$dishId] ?? null;
            $maxAllowed = ($stock && $stock['is_active']) ? min(25, max(0, (int) $stock['remaining_quantity'])) : 0;

            if ($maxAllowed === 0) {
                $cart[$id]['quantity'] = min(25, $quantity);
            } else {
                $cart[$id]['quantity'] = min($maxAllowed, $quantity);
            }

            if ($notes !== null) {
                $cart[$id]['notes'] = trim($notes) !== '' ? trim($notes) : null;
            }
        }

        session()->put(self::CART_KEY, $cart);

        return $this->summary();
    }

    public function remove(int $dishId): array
    {
        $cart = session()->get(self::CART_KEY, []);
        unset($cart[(string) $dishId]);
        session()->put(self::CART_KEY, $cart);

        return $this->summary();
    }

    public function clear(): void
    {
        session()->forget([self::CART_KEY, self::PROMO_KEY]);
    }

    public function setFulfillment(string $type): void
    {
        if (in_array($type, ['delivery', 'pickup'], true)) {
            session()->put(self::FULFILLMENT_KEY, $type);
        }
    }

    public function getFulfillment(): string
    {
        $type = session()->get(self::FULFILLMENT_KEY, 'delivery');

        return in_array($type, ['delivery', 'pickup'], true) ? $type : 'delivery';
    }

    public function applyPromo(string $rawCode): array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return ['ok' => false, 'message' => 'Please enter a promo code.'];
        }

        $promo = PromoCode::where('code', $code)->where('is_active', true)->first();
        if (! $promo) {
            return ['ok' => false, 'message' => 'Promo code not found or expired.'];
        }

        $summary = $this->summary();
        if ($summary['subtotal_cents'] < $promo->min_order_cents) {
            $minFormatted = '$'.number_format($promo->min_order_cents / 100, 2);

            return [
                'ok' => false,
                'message' => "{$promo->code} requires a minimum order of {$minFormatted}.",
            ];
        }

        session()->put(self::PROMO_KEY, $promo->code);

        return [
            'ok' => true,
            'message' => "Promo {$promo->code} applied ({$promo->description}).",
        ];
    }

    public function removePromo(): void
    {
        session()->forget(self::PROMO_KEY);
    }

    public function summary(): array
    {
        $rawCart = session()->get(self::CART_KEY, []);
        $fulfillment = $this->getFulfillment();
        $slot = $this->getSlot();
        $slotLabel = $this->inventory->formatSlotLabel($slot['date'], $slot['hour']);
        $freeThreshold = $this->getFreeDeliveryThresholdCents();
        $deliveryFeeSetting = $this->getDeliveryFeeCents();
        $taxRatePercent = $this->getTaxRatePercent();

        if (empty($rawCart)) {
            return [
                'items' => [],
                'item_count' => 0,
                'subtotal_cents' => 0,
                'discount_cents' => 0,
                'promo_code' => null,
                'promo_description' => null,
                'fulfillment_type' => $fulfillment,
                'slot_date' => $slot['date'],
                'slot_hour' => $slot['hour'],
                'slot_label' => $slotLabel,
                'delivery_fee_cents' => 0,
                'delivery_fee_setting_cents' => $deliveryFeeSetting,
                'free_delivery_threshold_cents' => $freeThreshold,
                'free_delivery_remaining_cents' => $freeThreshold,
                'tax_rate_percent' => $taxRatePercent,
                'tax_cents' => 0,
                'total_cents' => 0,
                'has_stock_issues' => false,
                'stock_warnings' => [],
            ];
        }

        $dishes = Dish::with('category')
            ->whereIn('id', array_keys($rawCart))
            ->where('is_available', true)
            ->get()
            ->keyBy('id');

        $stockMap = $this->inventory->getDishStockMap($slot['date'], $slot['hour'], $dishes->keys()->all());

        $items = [];
        $itemCount = 0;
        $subtotalCents = 0;
        $cleanedCart = [];
        $stockWarnings = [];

        foreach ($rawCart as $dishId => $entry) {
            $dish = $dishes->get((int) $dishId);
            if (! $dish) {
                continue;
            }

            $qty = max(1, (int) ($entry['quantity'] ?? 1));
            $notes = $entry['notes'] ?? null;
            $lineTotal = $dish->price_cents * $qty;
            $stock = $stockMap[$dish->id] ?? null;
            $remaining = ($stock && $stock['is_active']) ? (int) $stock['remaining_quantity'] : 0;
            $exceedsStock = $qty > $remaining;

            if ($exceedsStock) {
                $stockWarnings[] = $remaining > 0
                    ? "Only {$remaining} left of {$dish->name} for {$slotLabel} (you have {$qty} in your bag)."
                    : "{$dish->name} is sold out for {$slotLabel}. Switch hour slot or remove it.";
            }

            $cleanedCart[(string) $dish->id] = [
                'quantity' => $qty,
                'notes' => $notes,
            ];

            $items[] = [
                'dish' => $dish,
                'dish_id' => $dish->id,
                'name' => $dish->name,
                'slug' => $dish->slug,
                'category_name' => $dish->category?->name,
                'image_url' => $dish->image_url,
                'unit_price_cents' => $dish->price_cents,
                'quantity' => $qty,
                'notes' => $notes,
                'line_total_cents' => $lineTotal,
                'remaining_quantity' => $remaining,
                'stock_status' => $stock['status'] ?? 'sold_out',
                'exceeds_stock' => $exceedsStock,
            ];

            $itemCount += $qty;
            $subtotalCents += $lineTotal;
        }

        if (count($cleanedCart) !== count($rawCart)) {
            session()->put(self::CART_KEY, $cleanedCart);
        }

        $promoCode = session()->get(self::PROMO_KEY);
        $discountCents = 0;
        $promoDescription = null;

        if ($promoCode) {
            $promo = PromoCode::where('code', $promoCode)->where('is_active', true)->first();
            if ($promo) {
                $discountCents = $promo->calculateDiscountCents($subtotalCents);
                if ($discountCents > 0) {
                    $promoDescription = $promo->description;
                } else {
                    $promoCode = null;
                    session()->forget(self::PROMO_KEY);
                }
            } else {
                $promoCode = null;
                session()->forget(self::PROMO_KEY);
            }
        }

        $deliveryFeeCents = 0;
        if ($fulfillment === 'delivery' && $subtotalCents > 0 && $subtotalCents < $freeThreshold) {
            $deliveryFeeCents = $deliveryFeeSetting;
        }

        $taxable = max(0, $subtotalCents - $discountCents);
        $taxCents = (int) round($taxable * ($taxRatePercent / 100));
        $totalCents = $taxable + $deliveryFeeCents + $taxCents;

        return [
            'items' => $items,
            'item_count' => $itemCount,
            'subtotal_cents' => $subtotalCents,
            'discount_cents' => $discountCents,
            'promo_code' => $promoCode,
            'promo_description' => $promoDescription,
            'fulfillment_type' => $fulfillment,
            'slot_date' => $slot['date'],
            'slot_hour' => $slot['hour'],
            'slot_label' => $slotLabel,
            'delivery_fee_cents' => $deliveryFeeCents,
            'delivery_fee_setting_cents' => $deliveryFeeSetting,
            'free_delivery_threshold_cents' => $freeThreshold,
            'free_delivery_remaining_cents' => max(0, $freeThreshold - $subtotalCents),
            'tax_rate_percent' => $taxRatePercent,
            'tax_cents' => $taxCents,
            'total_cents' => $totalCents,
            'has_stock_issues' => ! empty($stockWarnings),
            'stock_warnings' => $stockWarnings,
        ];
    }
}
