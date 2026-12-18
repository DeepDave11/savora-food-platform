<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Dish;
use App\Models\DishHourlyInventory;
use App\Models\Order;
use App\Models\StoreSetting;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function getOperatingHours(): array
    {
        $open = max(0, min(22, StoreSetting::getInt('open_hour', 10)));
        $close = max($open, min(23, StoreSetting::getInt('close_hour', 22)));

        return range($open, $close);
    }

    public function getOpenHour(): int
    {
        return max(0, min(22, StoreSetting::getInt('open_hour', 10)));
    }

    public function getCloseHour(): int
    {
        return max($this->getOpenHour(), min(23, StoreSetting::getInt('close_hour', 22)));
    }

    public function isKitchenCurrentlyOpen(): bool
    {
        $hour = now()->hour;

        return $hour >= $this->getOpenHour() && $hour <= $this->getCloseHour();
    }

    public function getDefaultSlot(): array
    {
        $now = now();
        $open = $this->getOpenHour();
        $close = $this->getCloseHour();

        if ($now->hour < $open) {
            return [
                'date' => $now->toDateString(),
                'hour' => $open,
            ];
        }

        if ($now->hour > $close) {
            return [
                'date' => $now->copy()->addDay()->toDateString(),
                'hour' => $open,
            ];
        }

        return [
            'date' => $now->toDateString(),
            'hour' => $now->hour,
        ];
    }

    public function normalizeSlot(?string $date, ?int $hour): array
    {
        $default = $this->getDefaultSlot();
        $open = $this->getOpenHour();
        $close = $this->getCloseHour();

        try {
            $parsedDate = $date ? Carbon::parse($date)->toDateString() : $default['date'];
        } catch (\Throwable) {
            $parsedDate = $default['date'];
        }

        $today = now()->toDateString();
        if ($parsedDate < $today) {
            $parsedDate = $default['date'];
        }

        $resolvedHour = $hour !== null ? max($open, min($close, (int) $hour)) : $default['hour'];

        return [
            'date' => $parsedDate,
            'hour' => $resolvedHour,
        ];
    }

    public function formatSlotLabel(string $date, int $hour): string
    {
        $carbon = Carbon::parse($date);
        $day = $carbon->isToday()
            ? 'Today'
            : ($carbon->isTomorrow() ? 'Tomorrow' : $carbon->format('D, M j'));

        return $day.' · '.DishHourlyInventory::formatHourWindow($hour);
    }

    public function getSlotOptions(int $days = 3): array
    {
        $hours = $this->getOperatingHours();
        $today = now()->startOfDay();
        $currentHour = now()->hour;
        $options = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $day = $today->copy()->addDays($offset);
            $dateStr = $day->toDateString();
            $dayLabel = match ($offset) {
                0 => 'Today',
                1 => 'Tomorrow',
                default => $day->format('D, M j'),
            };

            $hourItems = [];
            foreach ($hours as $h) {
                if ($offset === 0 && $h < $currentHour) {
                    continue;
                }
                $hourItems[] = [
                    'date' => $dateStr,
                    'hour' => $h,
                    'day_label' => $dayLabel,
                    'short_label' => DishHourlyInventory::formatHourShort($h),
                    'window_label' => DishHourlyInventory::formatHourWindow($h),
                    'full_label' => $dayLabel.' · '.DishHourlyInventory::formatHourWindow($h),
                ];
            }

            if (! empty($hourItems)) {
                $options[] = [
                    'date' => $dateStr,
                    'label' => $dayLabel,
                    'hours' => $hourItems,
                ];
            }
        }

        return $options;
    }

    public function getDishStockMap(string $date, int $hour, ?array $dishIds = null): array
    {
        $query = DishHourlyInventory::query()
            ->whereDate('inventory_date', $date)
            ->where('hour', $hour);

        if ($dishIds !== null) {
            $query->whereIn('dish_id', $dishIds);
        }

        $rows = $query->get()->keyBy('dish_id');

        $targetIds = $dishIds ?? Dish::pluck('id')->all();
        $map = [];
        $lowDefault = StoreSetting::getInt('low_stock_default', 3);

        foreach ($targetIds as $dishId) {
            /** @var DishHourlyInventory|null $inv */
            $inv = $rows->get((int) $dishId);
            if ($inv) {
                $map[(int) $dishId] = $inv->toStockArray();
            } else {
                $map[(int) $dishId] = [
                    'id' => null,
                    'dish_id' => (int) $dishId,
                    'inventory_date' => $date,
                    'hour' => $hour,
                    'hour_label' => DishHourlyInventory::formatHourWindow($hour),
                    'initial_quantity' => 0,
                    'sold_quantity' => 0,
                    'remaining_quantity' => 0,
                    'low_stock_threshold' => $lowDefault,
                    'is_active' => false,
                    'status' => 'sold_out',
                ];
            }
        }

        return $map;
    }

    public function getDishDayStrip(Dish $dish, string $date): array
    {
        $hours = $this->getOperatingHours();
        $rows = DishHourlyInventory::query()
            ->where('dish_id', $dish->id)
            ->whereDate('inventory_date', $date)
            ->get()
            ->keyBy('hour');

        $lowDefault = StoreSetting::getInt('low_stock_default', 3);
        $strip = [];

        foreach ($hours as $h) {
            /** @var DishHourlyInventory|null $inv */
            $inv = $rows->get($h);
            $strip[] = $inv ? $inv->toStockArray() : [
                'id' => null,
                'dish_id' => $dish->id,
                'inventory_date' => $date,
                'hour' => $h,
                'hour_label' => DishHourlyInventory::formatHourWindow($h),
                'initial_quantity' => 0,
                'sold_quantity' => 0,
                'remaining_quantity' => 0,
                'low_stock_threshold' => $lowDefault,
                'is_active' => false,
                'status' => 'sold_out',
            ];
        }

        return $strip;
    }

    public function reserveStockForOrder(Order $order, array $items): void
    {
        if (! $order->scheduled_date || $order->scheduled_hour === null) {
            return;
        }

        $date = Carbon::parse($order->scheduled_date)->toDateString();
        $hour = (int) $order->scheduled_hour;

        foreach ($items as $item) {
            $dishId = (int) ($item['dish_id'] ?? $item->dish_id);
            $qty = (int) ($item['quantity'] ?? $item->quantity);
            $name = (string) ($item['name'] ?? $item['dish_name'] ?? "Dish #{$dishId}");

            if ($qty <= 0 || $dishId <= 0) {
                continue;
            }

            $affected = DB::table('dish_hourly_inventories')
                ->where('dish_id', $dishId)
                ->whereDate('inventory_date', $date)
                ->where('hour', $hour)
                ->where('is_active', true)
                ->whereRaw('(initial_quantity - sold_quantity) >= ?', [$qty])
                ->update([
                    'sold_quantity' => DB::raw('sold_quantity + '.(int) $qty),
                    'updated_at' => now(),
                ]);

            if ($affected !== 1) {
                $current = DishHourlyInventory::where('dish_id', $dishId)
                    ->whereDate('inventory_date', $date)
                    ->where('hour', $hour)
                    ->first();
                $available = ($current && $current->is_active) ? $current->remaining_quantity : 0;

                $message = $available > 0
                    ? "Only {$available} left for {$name} in ".DishHourlyInventory::formatHourWindow($hour).'. Please adjust your bag.'
                    : "{$name} is sold out for ".DishHourlyInventory::formatHourWindow($hour).'. Please pick another hour or remove it.';

                throw new InsufficientStockException($message, $dishId, $available);
            }
        }

        $order->update(['stock_deducted' => true]);
    }

    public function restoreStockForOrder(Order $order): void
    {
        if (! $order->stock_deducted || ! $order->scheduled_date || $order->scheduled_hour === null) {
            return;
        }

        $date = Carbon::parse($order->scheduled_date)->toDateString();
        $hour = (int) $order->scheduled_hour;

        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if (! $item->dish_id || $item->quantity <= 0) {
                continue;
            }

            DB::table('dish_hourly_inventories')
                ->where('dish_id', $item->dish_id)
                ->whereDate('inventory_date', $date)
                ->where('hour', $hour)
                ->update([
                    'sold_quantity' => DB::raw('CASE WHEN sold_quantity >= '.(int) $item->quantity.' THEN sold_quantity - '.(int) $item->quantity.' ELSE 0 END'),
                    'updated_at' => now(),
                ]);
        }

        $order->update(['stock_deducted' => false]);
    }

    public function generateDayInventory(string $date, bool $overwrite = false, ?Collection $dishes = null): int
    {
        $dishes ??= Dish::with('category')->get();
        $hours = $this->getOperatingHours();
        $lowDefault = StoreSetting::getInt('low_stock_default', 3);
        $count = 0;

        foreach ($dishes as $dish) {
            $slug = $dish->category?->slug ?? '';
            foreach ($hours as $hour) {
                $qty = $this->curveQuantity($slug, $hour, (int) $dish->id, $date);

                $existing = DishHourlyInventory::where('dish_id', $dish->id)
                    ->whereDate('inventory_date', $date)
                    ->where('hour', $hour)
                    ->first();

                if ($existing && ! $overwrite) {
                    continue;
                }

                if ($existing) {
                    $existing->update([
                        'initial_quantity' => max($existing->sold_quantity, $qty),
                        'low_stock_threshold' => $lowDefault,
                        'is_active' => $dish->is_available,
                    ]);
                } else {
                    DishHourlyInventory::create([
                        'dish_id' => $dish->id,
                        'inventory_date' => $date,
                        'hour' => $hour,
                        'initial_quantity' => $qty,
                        'sold_quantity' => 0,
                        'low_stock_threshold' => $lowDefault,
                        'is_active' => $dish->is_available,
                    ]);
                }
                $count++;
            }
        }

        return $count;
    }

    public function curveQuantity(string $categorySlug, int $hour, int $dishId, string $date): int
    {
        $isLunch = $hour >= 12 && $hour <= 14;
        $isAfternoon = $hour >= 15 && $hour <= 17;
        $isDinner = $hour >= 18 && $hour <= 21;

        $base = match ($categorySlug) {
            'signature-bowls' => $isLunch ? 22 : ($isDinner ? 18 : ($isAfternoon ? 10 : 8)),
            'wood-fired-pizza' => $isDinner ? 24 : ($isLunch ? 14 : ($isAfternoon ? 9 : 6)),
            'artisan-burgers' => $isDinner ? 22 : ($isLunch ? 18 : ($isAfternoon ? 10 : 7)),
            'handcrafted-pasta' => $isDinner ? 20 : ($isLunch ? 13 : ($isAfternoon ? 8 : 5)),
            'sweet-finishes' => $isDinner ? 16 : ($isAfternoon ? 15 : ($isLunch ? 12 : 9)),
            'craft-beverages' => ($isLunch || $isDinner) ? 26 : 18,
            default => ($isLunch || $isDinner) ? 18 : 10,
        };

        // Deterministic slight variation per dish/date/hour so repeated runs are consistent
        $seed = abs(crc32("{$dishId}-{$date}-{$hour}")) % 5; // 0..4

        return max(4, $base - 2 + $seed);
    }

    public function copyDayInventory(string $sourceDate, string $targetDate, bool $overwrite = false): int
    {
        $sourceRows = DishHourlyInventory::whereDate('inventory_date', $sourceDate)->get();
        $count = 0;

        foreach ($sourceRows as $row) {
            $existing = DishHourlyInventory::where('dish_id', $row->dish_id)
                ->whereDate('inventory_date', $targetDate)
                ->where('hour', $row->hour)
                ->first();

            if ($existing && ! $overwrite) {
                continue;
            }

            if ($existing) {
                $existing->update([
                    'initial_quantity' => max($existing->sold_quantity, $row->initial_quantity),
                    'low_stock_threshold' => $row->low_stock_threshold,
                    'is_active' => $row->is_active,
                ]);
            } else {
                DishHourlyInventory::create([
                    'dish_id' => $row->dish_id,
                    'inventory_date' => $targetDate,
                    'hour' => $row->hour,
                    'initial_quantity' => $row->initial_quantity,
                    'sold_quantity' => 0,
                    'low_stock_threshold' => $row->low_stock_threshold,
                    'is_active' => $row->is_active,
                ]);
            }
            $count++;
        }

        return $count;
    }

    public function ensureDishHasSlotsForDays(Dish $dish, int $days = 3): void
    {
        $today = now()->startOfDay();
        $hours = $this->getOperatingHours();
        $lowDefault = StoreSetting::getInt('low_stock_default', 3);
        $dish->loadMissing('category');
        $slug = $dish->category?->slug ?? '';

        for ($i = 0; $i < $days; $i++) {
            $date = $today->copy()->addDays($i)->toDateString();
            foreach ($hours as $hour) {
                DishHourlyInventory::firstOrCreate(
                    [
                        'dish_id' => $dish->id,
                        'inventory_date' => $date,
                        'hour' => $hour,
                    ],
                    [
                        'initial_quantity' => $this->curveQuantity($slug, $hour, $dish->id, $date),
                        'sold_quantity' => 0,
                        'low_stock_threshold' => $lowDefault,
                        'is_active' => $dish->is_available,
                    ]
                );
            }
        }
    }
}
