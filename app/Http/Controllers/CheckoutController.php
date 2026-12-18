<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Services\CartService;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly InventoryService $inventory,
    ) {}

    public function index(): View|RedirectResponse
    {
        $summary = $this->cart->summary();
        if ($summary['item_count'] === 0) {
            return redirect()->route('cart.index')->with('error', 'Your bag is empty. Add a dish before checking out.');
        }

        return view('checkout.index', [
            'cartSummary' => $summary,
            'slotOptions' => $this->inventory->getSlotOptions(3),
            'user' => Auth::user(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'fulfillment_type' => ['required', 'in:delivery,pickup'],
            'scheduled_date' => ['nullable', 'date'],
            'scheduled_hour' => ['nullable', 'integer', 'min:0', 'max:23'],
            'delivery_address' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:255'],
            'delivery_notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cod,card_demo'],
        ], [
            'delivery_address.required_if' => 'Please enter a delivery address for delivery orders.',
        ]);

        if (! empty($validated['scheduled_date']) && isset($validated['scheduled_hour'])) {
            $this->cart->setSlot($validated['scheduled_date'], (int) $validated['scheduled_hour']);
        }

        $this->cart->setFulfillment($validated['fulfillment_type']);
        $summary = $this->cart->summary();

        if ($summary['item_count'] === 0) {
            return redirect()->route('cart.index')->with('error', 'Your bag is empty.');
        }

        if ($summary['has_stock_issues']) {
            return redirect()
                ->route('cart.index')
                ->with('error', implode(' ', $summary['stock_warnings']));
        }

        try {
            $order = DB::transaction(function () use ($validated, $summary) {
                $order = Order::create([
                    'order_number' => $this->generateOrderNumber(),
                    'user_id' => Auth::id(),
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                    'customer_phone' => $validated['customer_phone'],
                    'delivery_address' => $validated['fulfillment_type'] === 'delivery'
                        ? $validated['delivery_address']
                        : null,
                    'delivery_notes' => $validated['delivery_notes'] ?? null,
                    'fulfillment_type' => $validated['fulfillment_type'],
                    'scheduled_date' => $summary['slot_date'],
                    'scheduled_hour' => $summary['slot_hour'],
                    'stock_deducted' => false,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => $validated['payment_method'] === 'card_demo' ? 'paid' : 'pending',
                    'status' => 'confirmed',
                    'subtotal_cents' => $summary['subtotal_cents'],
                    'delivery_fee_cents' => $summary['delivery_fee_cents'],
                    'tax_cents' => $summary['tax_cents'],
                    'discount_cents' => $summary['discount_cents'],
                    'promo_code' => $summary['promo_code'],
                    'total_cents' => $summary['total_cents'],
                ]);

                foreach ($summary['items'] as $item) {
                    $order->items()->create([
                        'dish_id' => $item['dish_id'],
                        'dish_name' => $item['name'],
                        'unit_price_cents' => $item['unit_price_cents'],
                        'quantity' => $item['quantity'],
                        'line_total_cents' => $item['line_total_cents'],
                        'special_instructions' => $item['notes'],
                    ]);
                }

                $this->inventory->reserveStockForOrder($order, $summary['items']);

                return $order;
            });
        } catch (InsufficientStockException $e) {
            return redirect()
                ->route('cart.index')
                ->with('error', $e->getMessage());
        }

        $this->cart->clear();

        $verifiedOrders = session()->get('verified_orders', []);
        $verifiedOrders[] = $order->order_number;
        session()->put('verified_orders', array_values(array_unique($verifiedOrders)));

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Order {$order->order_number} confirmed for {$summary['slot_label']}!");
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'SAV-'.random_int(10000, 99999);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
