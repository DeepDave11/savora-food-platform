@extends('layouts.app')

@section('title', 'Your Bag — ' . ($storeSettings['store_name'] ?? 'Savora') . ' Kitchen')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl font-bold text-stone-900">Your Order Bag</h1>
                <p class="mt-1 text-sm text-stone-500">Review your dishes, pick an hourly slot, apply a promo code, or adjust preferences.</p>
            </div>
            <a href="{{ route('home') }}" class="text-sm font-semibold text-orange-600 hover:underline">
                + Add more dishes
            </a>
        </div>

        @if(empty($cartSummary['items']))
            <div class="mt-10 rounded-3xl border border-stone-200 bg-white p-14 text-center shadow-2xs">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-orange-50 text-3xl">🍽️</div>
                <h2 class="mt-4 font-display text-2xl font-bold text-stone-900">Your bag is empty</h2>
                <p class="mt-2 text-sm text-stone-500">Explore our fresh bowls, wood-fired pizzas, and handmade pastas.</p>
                <a href="{{ route('home') }}" class="mt-6 inline-flex rounded-xl bg-orange-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-orange-700">
                    Browse the Menu
                </a>
            </div>
        @else
            <div class="mt-8 grid gap-8 lg:grid-cols-12">
                {{-- Items List --}}
                <div class="lg:col-span-8 space-y-4">
                    @if(!empty($cartSummary['stock_warnings']))
                        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-3.5 text-sm text-rose-900 space-y-1">
                            <p class="font-bold">Stock adjustment needed for {{ $cartSummary['slot_label'] }}:</p>
                            @foreach($cartSummary['stock_warnings'] as $warning)
                                <p>• {{ $warning }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if($cartSummary['fulfillment_type'] === 'delivery' && $cartSummary['free_delivery_remaining_cents'] > 0)
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3.5 text-sm text-amber-900">
                            Add <strong>{{ \App\Models\Order::formatMoney($cartSummary['free_delivery_remaining_cents']) }}</strong> more to unlock <strong>free delivery</strong>!
                        </div>
                    @elseif($cartSummary['fulfillment_type'] === 'delivery')
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm text-emerald-900">
                            🎉 You’ve unlocked <strong>free delivery</strong> on this order!
                        </div>
                    @endif

                    <div class="divide-y divide-stone-100 rounded-2xl border border-stone-200 bg-white shadow-2xs">
                        @foreach($cartSummary['items'] as $item)
                            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center {{ !empty($item['exceeds_stock']) ? 'bg-rose-50/40' : '' }}">
                                <img
                                    src="{{ $item['image_url'] }}"
                                    alt="{{ $item['name'] }}"
                                    onerror="this.onerror=null;this.src='/images/fallback-food.svg';"
                                    class="h-24 w-28 shrink-0 rounded-xl object-cover bg-orange-50"
                                />

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="text-xs font-medium text-orange-700">{{ $item['category_name'] }}</p>
                                            <a href="{{ route('dishes.show', $item['slug']) }}" class="font-display text-lg font-bold text-stone-900 hover:text-orange-600">
                                                {{ $item['name'] }}
                                            </a>
                                        </div>
                                        <span class="text-base font-bold text-stone-900">
                                            {{ \App\Models\Order::formatMoney($item['line_total_cents']) }}
                                        </span>
                                    </div>

                                    <p class="mt-0.5 text-xs text-stone-500">
                                        {{ \App\Models\Order::formatMoney($item['unit_price_cents']) }} each ·
                                        <span class="{{ !empty($item['exceeds_stock']) ? 'font-bold text-rose-600' : 'text-emerald-700 font-medium' }}">
                                            {{ $item['remaining_quantity'] }} left this hour
                                        </span>
                                    </p>

                                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                        <form method="POST" action="{{ route('cart.update', $item['dish_id']) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <label class="text-xs text-stone-500" for="qty-{{ $item['dish_id'] }}">Qty</label>
                                            <input
                                                id="qty-{{ $item['dish_id'] }}"
                                                type="number"
                                                name="quantity"
                                                min="0"
                                                max="{{ max(1, min(25, $item['remaining_quantity'] ?: 1)) }}"
                                                value="{{ $item['quantity'] }}"
                                                class="w-16 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs font-semibold text-stone-900"
                                            />
                                            <input
                                                type="text"
                                                name="notes"
                                                value="{{ $item['notes'] }}"
                                                placeholder="Kitchen note…"
                                                class="w-44 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs text-stone-800 placeholder:text-stone-400"
                                            />
                                            <button type="submit" class="rounded-lg bg-stone-100 px-3 py-1.5 text-xs font-semibold text-stone-800 hover:bg-stone-200 cursor-pointer">
                                                Update
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('cart.remove', $item['dish_id']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                                Remove
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Order Summary --}}
                <div class="lg:col-span-4">
                    <div class="sticky top-24 space-y-5 rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs">
                        <h2 class="font-display text-xl font-bold text-stone-900">Order Summary</h2>

                        {{-- Hour Slot Picker --}}
                        <form method="POST" action="{{ route('cart.slot') }}" data-slot-form class="space-y-2 rounded-xl border border-orange-200 bg-orange-50/50 p-3.5">
                            @csrf
                            <label for="cart-slot-select" class="block text-[11px] font-bold uppercase tracking-wider text-orange-800">🕒 Delivery / Pickup Hour</label>
                            <div class="flex gap-2">
                                <select id="cart-slot-select" data-slot-picker class="flex-1 rounded-lg border border-orange-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-stone-900 focus:border-orange-500 focus:outline-none">
                                    @foreach($slotOptions as $dayGroup)
                                        <optgroup label="{{ $dayGroup['label'] }} ({{ $dayGroup['date'] }})">
                                            @foreach($dayGroup['hours'] as $h)
                                                <option value="{{ $h['date'] }}|{{ $h['hour'] }}" @selected($cartSummary['slot_date'] === $h['date'] && $cartSummary['slot_hour'] === $h['hour'])>
                                                    {{ $h['full_label'] }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <input type="hidden" name="slot_date" value="{{ $cartSummary['slot_date'] }}" />
                                <input type="hidden" name="slot_hour" value="{{ $cartSummary['slot_hour'] }}" />
                                <button type="submit" class="rounded-lg bg-orange-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-orange-700 cursor-pointer">Set</button>
                            </div>
                        </form>

                        {{-- Fulfillment Toggle --}}
                        <form method="POST" action="{{ route('cart.fulfillment') }}" class="grid grid-cols-2 rounded-xl border border-stone-200 bg-stone-50 p-1 text-xs font-semibold">
                            @csrf
                            <button type="submit" name="fulfillment_type" value="delivery" class="rounded-lg py-2 transition cursor-pointer {{ $cartSummary['fulfillment_type'] === 'delivery' ? 'bg-orange-600 text-white shadow-2xs' : 'text-stone-600' }}">
                                🛵 Delivery
                            </button>
                            <button type="submit" name="fulfillment_type" value="pickup" class="rounded-lg py-2 transition cursor-pointer {{ $cartSummary['fulfillment_type'] === 'pickup' ? 'bg-orange-600 text-white shadow-2xs' : 'text-stone-600' }}">
                                🛍️ Pickup
                            </button>
                        </form>

                        {{-- Promo Code --}}
                        @if($cartSummary['promo_code'])
                            <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs">
                                <div>
                                    <span class="font-mono font-bold text-emerald-900">{{ $cartSummary['promo_code'] }}</span>
                                    <p class="text-emerald-700">{{ $cartSummary['promo_description'] }}</p>
                                </div>
                                <form method="POST" action="{{ route('cart.promo.remove') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-rose-600 hover:underline cursor-pointer">Remove</button>
                                </form>
                            </div>
                        @else
                            <form method="POST" action="{{ route('cart.promo.apply') }}" class="flex gap-2">
                                @csrf
                                <input
                                    type="text"
                                    name="code"
                                    placeholder="Promo code"
                                    class="flex-1 rounded-xl border border-stone-300 px-3 py-2 text-xs uppercase text-stone-900 placeholder:normal-case focus:border-orange-500 focus:outline-none"
                                />
                                <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-xs font-semibold text-white hover:bg-orange-600 cursor-pointer">
                                    Apply
                                </button>
                            </form>
                        @endif

                        <dl class="space-y-2.5 border-t border-stone-100 pt-4 text-sm">
                            <div class="flex justify-between text-stone-600">
                                <dt>Subtotal</dt>
                                <dd class="font-medium text-stone-900">{{ \App\Models\Order::formatMoney($cartSummary['subtotal_cents']) }}</dd>
                            </div>
                            @if($cartSummary['discount_cents'] > 0)
                                <div class="flex justify-between text-emerald-700">
                                    <dt>Promo Discount</dt>
                                    <dd class="font-semibold">−{{ \App\Models\Order::formatMoney($cartSummary['discount_cents']) }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between text-stone-600">
                                <dt>{{ $cartSummary['fulfillment_type'] === 'pickup' ? 'Pickup Fee' : 'Delivery Fee' }}</dt>
                                <dd class="font-medium text-stone-900">
                                    {{ $cartSummary['delivery_fee_cents'] === 0 ? 'Free' : \App\Models\Order::formatMoney($cartSummary['delivery_fee_cents']) }}
                                </dd>
                            </div>
                            <div class="flex justify-between text-stone-600">
                                <dt>Estimated Tax ({{ $cartSummary['tax_rate_percent'] }}%)</dt>
                                <dd class="font-medium text-stone-900">{{ \App\Models\Order::formatMoney($cartSummary['tax_cents']) }}</dd>
                            </div>
                            <div class="flex justify-between border-t border-stone-200 pt-3 text-base font-bold text-stone-900">
                                <dt>Total</dt>
                                <dd>{{ \App\Models\Order::formatMoney($cartSummary['total_cents']) }}</dd>
                            </div>
                        </dl>

                        <a href="{{ route('checkout.index') }}" class="flex w-full items-center justify-center rounded-xl px-6 py-3.5 text-sm font-semibold shadow-sm transition {{ $cartSummary['has_stock_issues'] ? 'bg-stone-300 text-stone-600 pointer-events-none' : 'bg-orange-600 text-white hover:bg-orange-700' }}">
                            Proceed to Checkout →
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
