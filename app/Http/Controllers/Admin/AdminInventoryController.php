<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Dish;
use App\Models\DishHourlyInventory;
use App\Models\StoreSetting;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminInventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $date = $request->filled('date')
            ? Carbon::parse($request->string('date')->toString())->toDateString()
            : now()->toDateString();

        $categoryId = $request->integer('category_id');
        $hours = $this->inventory->getOperatingHours();

        $dishesQuery = Dish::with('category')->orderBy('category_id')->orderBy('name');
        if ($categoryId > 0) {
            $dishesQuery->where('category_id', $categoryId);
        }
        $dishes = $dishesQuery->get();

        $rows = DishHourlyInventory::whereDate('inventory_date', $date)
            ->whereIn('dish_id', $dishes->pluck('id'))
            ->get();

        $matrix = [];
        $totalInitial = 0;
        $totalSold = 0;
        $lowCount = 0;
        $soldOutCount = 0;

        foreach ($rows as $row) {
            $matrix[$row->dish_id][$row->hour] = $row;
            $totalInitial += $row->initial_quantity;
            $totalSold += $row->sold_quantity;
            if ($row->is_sold_out) {
                $soldOutCount++;
            } elseif ($row->is_low_stock) {
                $lowCount++;
            }
        }

        return view('admin.inventory.index', [
            'date' => $date,
            'hours' => $hours,
            'dishes' => $dishes,
            'categories' => Category::orderBy('sort_order')->get(),
            'categoryId' => $categoryId,
            'matrix' => $matrix,
            'stats' => [
                'total_initial' => $totalInitial,
                'total_sold' => $totalSold,
                'total_remaining' => max(0, $totalInitial - $totalSold),
                'low_count' => $lowCount,
                'sold_out_count' => $soldOutCount,
            ],
            'currentHour' => $date === now()->toDateString() ? now()->hour : null,
        ]);
    }

    public function updateSlot(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'dish_id' => ['required', 'exists:dishes,id'],
            'inventory_date' => ['required', 'date'],
            'hour' => ['required', 'integer', 'min:0', 'max:23'],
            'initial_quantity' => ['nullable', 'integer', 'min:0', 'max:500'],
            'delta' => ['nullable', 'integer', 'min:-100', 'max:100'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $date = Carbon::parse($validated['inventory_date'])->toDateString();
        $hour = (int) $validated['hour'];
        $dishId = (int) $validated['dish_id'];

        $inv = DishHourlyInventory::firstOrCreate(
            [
                'dish_id' => $dishId,
                'inventory_date' => $date,
                'hour' => $hour,
            ],
            [
                'initial_quantity' => 0,
                'sold_quantity' => 0,
                'low_stock_threshold' => StoreSetting::getInt('low_stock_default', 3),
                'is_active' => true,
            ]
        );

        if (isset($validated['initial_quantity'])) {
            $inv->initial_quantity = max($inv->sold_quantity, (int) $validated['initial_quantity']);
        } elseif (isset($validated['delta'])) {
            $inv->initial_quantity = max($inv->sold_quantity, $inv->initial_quantity + (int) $validated['delta']);
        }

        if (isset($validated['low_stock_threshold'])) {
            $inv->low_stock_threshold = (int) $validated['low_stock_threshold'];
        }

        if ($request->has('is_active')) {
            $inv->is_active = $request->boolean('is_active');
        }

        $inv->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Slot updated.',
                'slot' => $inv->fresh()->toStockArray(),
            ]);
        }

        return back()->with('success', 'Hourly inventory slot updated.');
    }

    public function generateDay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'overwrite' => ['nullable', 'boolean'],
        ]);

        $date = Carbon::parse($validated['date'])->toDateString();
        $count = $this->inventory->generateDayInventory($date, $request->boolean('overwrite'));

        return back()->with('success', "Generated {$count} hourly inventory slots for {$date}.");
    }

    public function copyDay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_date' => ['required', 'date'],
            'target_date' => ['required', 'date'],
            'overwrite' => ['nullable', 'boolean'],
        ]);

        $source = Carbon::parse($validated['source_date'])->toDateString();
        $target = Carbon::parse($validated['target_date'])->toDateString();

        $count = $this->inventory->copyDayInventory($source, $target, $request->boolean('overwrite'));

        return back()->with('success', "Copied {$count} hourly slots from {$source} to {$target}.");
    }
}
