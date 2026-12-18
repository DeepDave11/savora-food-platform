<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function show(Order $order): View
    {
        abort_unless($this->canViewOrder($order), 403, 'Please verify your email on the Track Order page to view this receipt.');

        $order->load('items.dish');

        return view('orders.show', [
            'order' => $order,
        ]);
    }

    public function statusJson(Order $order): JsonResponse
    {
        abort_unless($this->canViewOrder($order), 403);

        $stepIndex = array_search($order->status, Order::PROGRESS_STEPS, true);

        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'status_badge_classes' => $order->status_badge_classes,
            'payment_status' => $order->payment_status,
            'step_index' => $stepIndex === false ? -1 : $stepIndex,
            'slot_label' => $order->slot_label,
            'updated_at' => $order->updated_at?->toIso8601String(),
        ]);
    }

    private function canViewOrder(Order $order): bool
    {
        $user = Auth::user();
        $verifiedOrders = session()->get('verified_orders', []);

        return ($user && ($user->isAdmin() || $order->user_id === $user->id))
            || in_array($order->order_number, $verifiedOrders, true);
    }

    public function trackForm(): View
    {
        return view('orders.track');
    }

    public function trackLookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:30'],
            'customer_email' => ['required', 'email', 'max:255'],
        ]);

        $order = Order::where('order_number', strtoupper(trim($validated['order_number'])))
            ->whereRaw('LOWER(customer_email) = ?', [strtolower(trim($validated['customer_email']))])
            ->first();

        if (! $order) {
            return back()
                ->withInput()
                ->withErrors(['order_number' => 'No matching order found for that order number and email.']);
        }

        $verifiedOrders = session()->get('verified_orders', []);
        $verifiedOrders[] = $order->order_number;
        session()->put('verified_orders', array_values(array_unique($verifiedOrders)));

        return redirect()->route('orders.show', $order);
    }

    public function myOrders(): View
    {
        $orders = Auth::user()
            ->orders()
            ->with('items')
            ->paginate(10);

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }
}
