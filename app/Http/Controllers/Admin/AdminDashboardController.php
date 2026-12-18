<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Dish;
use App\Models\DishHourlyInventory;
use App\Models\Order;
use App\Services\InventoryService;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(): View
    {
        $totalRevenueCents = (int) Order::where('status', '!=', 'cancelled')->sum('total_cents');
        $activeOrdersCount = Order::whereIn('status', ['pending', 'confirmed', 'preparing', 'out_for_delivery'])->count();
        $deliveredOrdersCount = Order::where('status', 'delivered')->count();
        $availableDishesCount = Dish::where('is_available', true)->count();
        $totalDishesCount = Dish::count();
        $categoriesCount = Category::count();

        $today = now()->toDateString();
        $defaultSlot = $this->inventory->getDefaultSlot();
        $hours = $this->inventory->getOperatingHours();

        // Today's hourly revenue & order volume chart
        $ordersByHour = Order::where('status', '!=', 'cancelled')
            ->whereDate('scheduled_date', $today)
            ->get()
            ->groupBy('scheduled_hour');

        $inventoryToday = DishHourlyInventory::whereDate('inventory_date', $today)
            ->get()
            ->groupBy('hour');

        $hourlyStats = [];
        $maxRevenue = 1;
        $totalInitialToday = 0;
        $totalSoldToday = 0;

        foreach ($hours as $h) {
            $hourOrders = $ordersByHour->get($h, collect());
            $rev = (int) $hourOrders->sum('total_cents');
            $ordCount = $hourOrders->count();
            $maxRevenue = max($maxRevenue, $rev);

            $slots = $inventoryToday->get($h, collect());
            $initialSum = (int) $slots->sum('initial_quantity');
            $soldSum = (int) $slots->sum('sold_quantity');
            $totalInitialToday += $initialSum;
            $totalSoldToday += $soldSum;

            $hourlyStats[] = [
                'hour' => $h,
                'short_label' => DishHourlyInventory::formatHourShort($h),
                'window_label' => DishHourlyInventory::formatHourWindow($h),
                'revenue_cents' => $rev,
                'orders_count' => $ordCount,
                'initial_qty' => $initialSum,
                'sold_qty' => $soldSum,
                'is_current' => $h === $defaultSlot['hour'] && $today === $defaultSlot['date'],
            ];
        }

        $sellThroughRate = $totalInitialToday > 0
            ? round(($totalSoldToday / $totalInitialToday) * 100, 1)
            : 0.0;

        // Low stock / sold out dishes for the active hour
        $lowStockSlots = DishHourlyInventory::with('dish.category')
            ->whereDate('inventory_date', $defaultSlot['date'])
            ->where('hour', $defaultSlot['hour'])
            ->get()
            ->filter(fn (DishHourlyInventory $row) => $row->is_low_stock || $row->is_sold_out)
            ->sortBy('remaining_quantity')
            ->values();

        $recentOrders = Order::with('items')
            ->latest()
            ->take(8)
            ->get();

        $defaultSlotLabel = $this->inventory->formatSlotLabel($defaultSlot['date'], $defaultSlot['hour']);

        return view('admin.dashboard', compact(
            'totalRevenueCents',
            'activeOrdersCount',
            'deliveredOrdersCount',
            'availableDishesCount',
            'totalDishesCount',
            'categoriesCount',
            'recentOrders',
            'hourlyStats',
            'maxRevenue',
            'sellThroughRate',
            'totalSoldToday',
            'totalInitialToday',
            'lowStockSlots',
            'defaultSlot',
            'defaultSlotLabel'
        ));
    }
}
