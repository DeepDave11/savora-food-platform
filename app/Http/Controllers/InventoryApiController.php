<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Dish;
use App\Models\DishHourlyInventory;
use App\Services\CartService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryApiController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly CartService $cart,
    ) {}

    public function inventory(Request $request): JsonResponse
    {
        $slot = $request->filled('date') || $request->filled('hour')
            ? $this->inventory->normalizeSlot(
                $request->string('date')->toString() ?: null,
                $request->filled('hour') ? $request->integer('hour') : null
            )
            : $this->cart->getSlot();

        $dishIds = $request->filled('dish_ids')
            ? array_values(array_filter(array_map('intval', explode(',', $request->string('dish_ids')->toString()))))
            : null;

        $stockMap = $this->inventory->getDishStockMap($slot['date'], $slot['hour'], $dishIds);

        return response()->json([
            'slot' => [
                'date' => $slot['date'],
                'hour' => $slot['hour'],
                'label' => $this->inventory->formatSlotLabel($slot['date'], $slot['hour']),
                'window_label' => DishHourlyInventory::formatHourWindow($slot['hour']),
                'is_open_now' => $this->inventory->isKitchenCurrentlyOpen(),
            ],
            'stock' => $stockMap,
            'cart' => $this->cart->summary(),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function menu(Request $request): JsonResponse
    {
        $activeCategory = $request->string('category')->toString();
        $search = trim($request->string('search')->toString());
        $dietary = trim($request->string('dietary')->toString());
        $sort = $request->string('sort', 'featured')->toString();

        $slot = ($request->filled('date') || $request->filled('hour'))
            ? $this->cart->setSlot(
                $request->string('date')->toString() ?: $this->cart->getSlot()['date'],
                $request->filled('hour') ? $request->integer('hour') : $this->cart->getSlot()['hour']
            )
            : $this->cart->getSlot();

        $dishesQuery = Dish::with('category')->available();

        if ($activeCategory !== '') {
            $dishesQuery->whereHas('category', fn ($q) => $q->where('slug', $activeCategory));
        }

        if ($search !== '') {
            $dishesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('subtitle', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($dietary !== '') {
            $dishesQuery->whereJsonContains('dietary_tags', $dietary);
        }

        match ($sort) {
            'price_asc' => $dishesQuery->orderBy('price_cents', 'asc'),
            'price_desc' => $dishesQuery->orderBy('price_cents', 'desc'),
            'fastest' => $dishesQuery->orderBy('prep_time_minutes', 'asc'),
            'rating' => $dishesQuery->orderByDesc('rating'),
            default => $dishesQuery->orderByDesc('is_featured')->orderByDesc('rating'),
        };

        $dishes = $dishesQuery->get();
        $stockMap = $this->inventory->getDishStockMap($slot['date'], $slot['hour'], $dishes->pluck('id')->all());

        $payload = $dishes->map(function (Dish $dish) use ($stockMap) {
            $stock = $stockMap[$dish->id] ?? null;

            return [
                'id' => $dish->id,
                'name' => $dish->name,
                'slug' => $dish->slug,
                'subtitle' => $dish->subtitle,
                'category_name' => $dish->category?->name,
                'category_icon' => $dish->category?->icon,
                'price_cents' => $dish->price_cents,
                'formatted_price' => $dish->formatted_price,
                'formatted_compare_at' => $dish->formatted_compare_at,
                'image_url' => $dish->image_url,
                'prep_time_minutes' => $dish->prep_time_minutes,
                'rating' => $dish->rating,
                'reviews_count' => $dish->reviews_count,
                'dietary_tags' => $dish->dietary_tags ?? [],
                'is_featured' => $dish->is_featured,
                'stock' => $stock,
            ];
        })->values();

        return response()->json([
            'slot' => [
                'date' => $slot['date'],
                'hour' => $slot['hour'],
                'label' => $this->inventory->formatSlotLabel($slot['date'], $slot['hour']),
                'window_label' => DishHourlyInventory::formatHourWindow($slot['hour']),
            ],
            'count' => $payload->count(),
            'dishes' => $payload,
            'cart' => $this->cart->summary(),
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug', 'icon']),
        ]);
    }
}
