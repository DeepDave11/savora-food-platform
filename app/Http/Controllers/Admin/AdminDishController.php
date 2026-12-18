<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Dish;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminDishController extends Controller
{
    private const DIETARY_OPTIONS = ['Chef Special', 'Vegetarian', 'Vegan', 'Gluten-Free', 'Spicy', 'High Protein'];

    public function index(Request $request): View
    {
        $categoryId = $request->integer('category_id');
        $dishesQuery = Dish::with('category')->orderByDesc('is_featured')->orderBy('name');

        if ($categoryId > 0) {
            $dishesQuery->where('category_id', $categoryId);
        }

        return view('admin.dishes.index', [
            'dishes' => $dishesQuery->paginate(15)->withQueryString(),
            'categories' => Category::orderBy('sort_order')->get(),
            'categoryId' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('admin.dishes.form', [
            'dish' => new Dish(['prep_time_minutes' => 15, 'is_available' => true]),
            'categories' => Category::orderBy('sort_order')->get(),
            'dietaryOptions' => self::DIETARY_OPTIONS,
        ]);
    }

    public function store(Request $request, InventoryService $inventory): RedirectResponse
    {
        $data = $this->validateDish($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        $dish = Dish::create($data);
        $inventory->ensureDishHasSlotsForDays($dish, 3);

        return redirect()->route('admin.dishes.index')->with('success', "{$data['name']} created with 3 days of hourly inventory slots.");
    }

    public function edit(Dish $dish): View
    {
        return view('admin.dishes.form', [
            'dish' => $dish,
            'categories' => Category::orderBy('sort_order')->get(),
            'dietaryOptions' => self::DIETARY_OPTIONS,
        ]);
    }

    public function update(Request $request, Dish $dish): RedirectResponse
    {
        $data = $this->validateDish($request);
        if ($dish->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $dish->id);
        }

        $dish->update($data);

        return redirect()->route('admin.dishes.index')->with('success', "{$dish->name} updated.");
    }

    public function toggleAvailability(Dish $dish): RedirectResponse
    {
        $dish->update(['is_available' => ! $dish->is_available]);

        $state = $dish->is_available ? 'available' : 'marked sold out';

        return back()->with('success', "{$dish->name} is now {$state}.");
    }

    public function destroy(Dish $dish): RedirectResponse
    {
        $name = $dish->name;
        $dish->delete();

        return redirect()->route('admin.dishes.index')->with('success', "{$name} deleted.");
    }

    private function validateDish(Request $request): array
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0.50', 'max:999'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0.50', 'max:999'],
            'image_url' => ['required', 'url', 'max:500'],
            'prep_time_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'calories' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'dietary_tags' => ['nullable', 'array'],
            'dietary_tags.*' => ['string', 'max:40'],
            'is_featured' => ['nullable', 'boolean'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $priceCents = (int) round(((float) $validated['price']) * 100);
        $compareAtCents = isset($validated['compare_at_price']) && $validated['compare_at_price'] !== null
            ? (int) round(((float) $validated['compare_at_price']) * 100)
            : null;

        return [
            'category_id' => (int) $validated['category_id'],
            'name' => $validated['name'],
            'subtitle' => $validated['subtitle'] ?? null,
            'description' => $validated['description'],
            'price_cents' => $priceCents,
            'compare_at_cents' => ($compareAtCents && $compareAtCents > $priceCents) ? $compareAtCents : null,
            'image_url' => $validated['image_url'],
            'prep_time_minutes' => (int) $validated['prep_time_minutes'],
            'calories' => $validated['calories'] !== null ? (int) $validated['calories'] : null,
            'dietary_tags' => array_values($validated['dietary_tags'] ?? []),
            'is_featured' => $request->boolean('is_featured'),
            'is_available' => $request->boolean('is_available'),
        ];
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'dish';
        $slug = $base;
        $counter = 2;

        while (
            Dish::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
