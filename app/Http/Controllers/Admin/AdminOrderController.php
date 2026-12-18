<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());
        $date = $request->string('date')->toString();
        $hour = $request->filled('hour') ? $request->integer('hour') : null;

        $ordersQuery = Order::with('items')->latest();

        if ($status !== '' && array_key_exists($status, Order::STATUSES)) {
            $ordersQuery->where('status', $status);
        }

        if ($date !== '') {
            $ordersQuery->whereDate('scheduled_date', $date);
        }

        if ($hour !== null) {
            $ordersQuery->where('scheduled_hour', $hour);
        }

        if ($search !== '') {
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        $orders = $ordersQuery->paginate(15)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'search' => $search,
            'date' => $date,
            'hour' => $hour,
            'hours' => $this->inventory->getOperatingHours(),
            'statuses' => Order::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
        ]);

        $newStatus = $validated['status'];
        $wasCancelled = $order->status === 'cancelled';
        $isCancelling = $newStatus === 'cancelled' && ! $wasCancelled;
        $isReopening = $wasCancelled && $newStatus !== 'cancelled';

        try {
            DB::transaction(function () use ($order, $newStatus, $isCancelling, $isReopening) {
                if ($isCancelling) {
                    $this->inventory->restoreStockForOrder($order);
                } elseif ($isReopening && ! $order->stock_deducted) {
                    $order->loadMissing('items');
                    $this->inventory->reserveStockForOrder($order, $order->items->all());
                }

                $updates = ['status' => $newStatus];
                if ($newStatus === 'delivered') {
                    $updates['payment_status'] = 'paid';
                }

                $order->update($updates);
            });
        } catch (InsufficientStockException $e) {
            return back()->with('error', 'Cannot reopen order: '.$e->getMessage());
        }

        $suffix = $isCancelling ? ' (hourly stock restored)' : ($isReopening ? ' (hourly stock re-reserved)' : '');

        return back()->with('success', "Order {$order->order_number} updated to ".Order::STATUSES[$newStatus].$suffix.'.');
    }
}
