<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(): View
    {
        return view('cart.index', [
            'cartSummary' => $this->cart->summary(),
            'slotOptions' => app(\App\Services\InventoryService::class)->getSlotOptions(3),
        ]);
    }

    public function add(Request $request, Dish $dish): JsonResponse|RedirectResponse
    {
        if (! $dish->is_available) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This dish is currently sold out.'], 422);
            }

            return back()->with('error', 'This dish is currently sold out.');
        }

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:25'],
            'notes' => ['nullable', 'string', 'max:250'],
        ]);

        $result = $this->cart->add(
            $dish,
            (int) ($validated['quantity'] ?? 1),
            $validated['notes'] ?? null
        );

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $result['message'],
                    'cart' => $result['cart'],
                ], 422);
            }

            return back()->with('error', $result['message']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $result['message'],
                'cart' => $result['cart'],
            ]);
        }

        return back()->with('success', $result['message']);
    }

    public function update(Request $request, int $dishId): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:25'],
            'notes' => ['nullable', 'string', 'max:250'],
        ]);

        $summary = $this->cart->updateQuantity(
            $dishId,
            (int) $validated['quantity'],
            $request->has('notes') ? ($validated['notes'] ?? '') : null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Bag updated.',
                'cart' => $summary,
            ]);
        }

        return back()->with('success', 'Your bag has been updated.');
    }

    public function remove(Request $request, int $dishId): JsonResponse|RedirectResponse
    {
        $summary = $this->cart->remove($dishId);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Item removed from bag.',
                'cart' => $summary,
            ]);
        }

        return back()->with('success', 'Item removed from your bag.');
    }

    public function applyPromo(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $result = $this->cart->applyPromo($request->string('code')->toString());

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function removePromo(): RedirectResponse
    {
        $this->cart->removePromo();

        return back()->with('success', 'Promo code removed.');
    }

    public function setFulfillment(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'fulfillment_type' => ['required', 'in:delivery,pickup'],
        ]);

        $this->cart->setFulfillment($validated['fulfillment_type']);

        if ($request->expectsJson()) {
            return response()->json([
                'cart' => $this->cart->summary(),
            ]);
        }

        return back();
    }

    public function setSlot(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'slot_date' => ['required', 'date'],
            'slot_hour' => ['required', 'integer', 'min:0', 'max:23'],
        ]);

        $slot = $this->cart->setSlot($validated['slot_date'], (int) $validated['slot_hour']);
        $summary = $this->cart->summary();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Switched slot to {$summary['slot_label']}.",
                'slot' => $slot,
                'cart' => $summary,
            ]);
        }

        $msg = "Delivery/pickup slot set to {$summary['slot_label']}.";

        return back()->with($summary['has_stock_issues'] ? 'error' : 'success', $summary['has_stock_issues'] ? implode(' ', $summary['stock_warnings']) : $msg);
    }
}
