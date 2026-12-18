<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Dish;
use App\Services\CartService;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly InventoryService $inventory,
    ) {}

    public function index(Request $request): View
    {
        if ($request->filled('slot_date') || $request->filled('slot_hour')) {
            $this->cart->setSlot(
                $request->string('slot_date')->toString() ?: $this->cart->getSlot()['date'],
                $request->filled('slot_hour') ? $request->integer('slot_hour') : $this->cart->getSlot()['hour']
            );
        }

        $slot = $this->cart->getSlot();
        $slotLabel = $this->inventory->formatSlotLabel($slot['date'], $slot['hour']);
        $slotOptions = $this->inventory->getSlotOptions(3);

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->withCount(['dishes' => fn ($q) => $q->where('is_available', true)])
            ->get();

        $activeCategory = $request->string('category')->toString();
        $search = trim($request->string('search')->toString());
        $dietary = trim($request->string('dietary')->toString());
        $sort = $request->string('sort', 'featured')->toString();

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
        $featuredDishes = Dish::with('category')->available()->featured()->orderByDesc('rating')->take(4)->get();

        $allDishIds = $dishes->pluck('id')->merge($featuredDishes->pluck('id'))->unique()->values()->all();
        $stockMap = $this->inventory->getDishStockMap($slot['date'], $slot['hour'], $allDishIds);

        // Derive dietary tags dynamically from active dishes
        $dietaryOptions = Dish::available()
            ->pluck('dietary_tags')
            ->flatten()
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        if (empty($dietaryOptions)) {
            $dietaryOptions = ['Chef Special', 'Vegetarian', 'Vegan', 'Gluten-Free', 'Spicy', 'High Protein'];
        }

        return view('storefront.index', [
            'categories' => $categories,
            'dishes' => $dishes,
            'featuredDishes' => $featuredDishes,
            'dietaryOptions' => $dietaryOptions,
            'activeCategory' => $activeCategory,
            'search' => $search,
            'dietary' => $dietary,
            'sort' => $sort,
            'slot' => $slot,
            'slotLabel' => $slotLabel,
            'slotOptions' => $slotOptions,
            'stockMap' => $stockMap,
            'isKitchenOpen' => $this->inventory->isKitchenCurrentlyOpen(),
            'cartSummary' => $this->cart->summary(),
        ]);
    }

    public function show(Request $request, Dish $dish): View
    {
        abort_unless($dish->is_available, 404);

        if ($request->filled('slot_date') || $request->filled('slot_hour')) {
            $this->cart->setSlot(
                $request->string('slot_date')->toString() ?: $this->cart->getSlot()['date'],
                $request->filled('slot_hour') ? $request->integer('slot_hour') : $this->cart->getSlot()['hour']
            );
        }

        $slot = $this->cart->getSlot();
        $slotLabel = $this->inventory->formatSlotLabel($slot['date'], $slot['hour']);
        $dish->load('category');

        $relatedDishes = Dish::with('category')
            ->available()
            ->where('category_id', $dish->category_id)
            ->where('id', '!=', $dish->id)
            ->take(3)
            ->get();

        $allIds = $relatedDishes->pluck('id')->push($dish->id)->all();
        $stockMap = $this->inventory->getDishStockMap($slot['date'], $slot['hour'], $allIds);
        $dayStrip = $this->inventory->getDishDayStrip($dish, $slot['date']);

        return view('storefront.show', [
            'dish' => $dish,
            'relatedDishes' => $relatedDishes,
            'slot' => $slot,
            'slotLabel' => $slotLabel,
            'slotStock' => $stockMap[$dish->id] ?? null,
            'stockMap' => $stockMap,
            'dayStrip' => $dayStrip,
            'cartSummary' => $this->cart->summary(),
        ]);
    }
}
