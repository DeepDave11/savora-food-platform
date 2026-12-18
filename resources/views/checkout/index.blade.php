@extends('layouts.app')

@section('title', 'Checkout — Savora Kitchen')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-stone-600 hover:text-orange-600">← Back to Bag</a>
        <h1 class="mt-3 font-display text-3xl font-bold text-stone-900">Checkout</h1>

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 grid gap-8 lg:grid-cols-12">
            @csrf

            <div class="lg:col-span-7 space-y-6">
                {{-- Contact Details --}}
                <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs space-y-4">
                    <h2 class="font-display text-xl font-bold text-stone-900">1. Contact Information</h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="customer_name" class="block text-xs font-semibold text-stone-700">Full Name</label>
                            <input
                                id="customer_name"
                                type="text"
                                name="customer_name"
                                value="{{ old('customer_name', $user?->name) }}"
                                required
                                class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-orange-500 focus:outline-none"
                            />
                            @error('customer_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="customer_phone" class="block text-xs font-semibold text-stone-700">Phone Number</label>
                            <input
                                id="customer_phone"
                                type="text"
                                name="customer_phone"
                                value="{{ old('customer_phone', $user?->phone) }}"
                                required
                                placeholder="+1 (555) 123-4567"
                                class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-orange-500 focus:outline-none"
                            />
                            @error('customer_phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="customer_email" class="block text-xs font-semibold text-stone-700">Email (for order receipt &amp; tracking)</label>
                        <input
                            id="customer_email"
                            type="email"
                            name="customer_email"
                            value="{{ old('customer_email', $user?->email) }}"
                            required
                            class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-orange-500 focus:outline-none"
                        />
                        @error('customer_email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Fulfillment Details --}}
                <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs space-y-4">
                    <h2 class="font-display text-xl font-bold text-stone-900">2. Fulfillment</h2>

                    @php $selectedFulfillment = old('fulfillment_type', $cartSummary['fulfillment_type']); @endphp
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $selectedFulfillment === 'delivery' ? 'border-orange-500 bg-orange-50/60' : 'border-stone-200' }}">
                            <input type="radio" name="fulfillment_type" value="delivery" @checked($selectedFulfillment === 'delivery') class="mt-1 accent-orange-600" onchange="document.getElementById('delivery-address-wrap').classList.remove('hidden')" />
                            <div>
                                <span class="block text-sm font-bold text-stone-900">🛵 Doorstep Delivery</span>
                                <span class="text-xs text-stone-500">20–30 min · {{ $cartSummary['subtotal_cents'] >= $cartSummary['free_delivery_threshold_cents'] ? 'Free' : \App\Models\Order::formatMoney($cartSummary['delivery_fee_setting_cents']) }}</span>
                            </div>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $selectedFulfillment === 'pickup' ? 'border-orange-500 bg-orange-50/60' : 'border-stone-200' }}">
                            <input type="radio" name="fulfillment_type" value="pickup" @checked($selectedFulfillment === 'pickup') class="mt-1 accent-orange-600" onchange="document.getElementById('delivery-address-wrap').classList.add('hidden')" />
                            <div>
                                <span class="block text-sm font-bold text-stone-900">🛍️ Kitchen Pickup</span>
                                <span class="text-xs text-stone-500">Ready in 15 min · Free</span>
                            </div>
                        </label>
                    </div>

                    <div class="rounded-xl border border-orange-200 bg-orange-50/50 p-4">
                        <label for="checkout-slot-picker" class="block text-xs font-bold uppercase tracking-wider text-orange-800">🕒 Reserved Hourly Slot</label>
                        <select id="checkout-slot-picker" data-slot-picker class="mt-2 w-full rounded-xl border border-orange-200 bg-white px-3 py-2 text-sm font-semibold text-stone-900 focus:border-orange-500 focus:outline-none">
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
                        <input type="hidden" name="scheduled_date" value="{{ $cartSummary['slot_date'] }}" />
                        <input type="hidden" name="scheduled_hour" value="{{ $cartSummary['slot_hour'] }}" />
                    </div>

                    <div id="delivery-address-wrap" class="{{ $selectedFulfillment === 'pickup' ? 'hidden' : '' }}">
                        <label for="delivery_address" class="block text-xs font-semibold text-stone-700">Delivery Address</label>
                        <input
                            id="delivery_address"
                            type="text"
                            name="delivery_address"
                            value="{{ old('delivery_address', $user?->default_address) }}"
                            placeholder="Street address, apartment/suite, city"
                            class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-orange-500 focus:outline-none"
                        />
                        @error('delivery_address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="delivery_notes" class="block text-xs font-semibold text-stone-700">Delivery / Pickup Notes (Optional)</label>
                        <textarea
                            id="delivery_notes"
                            name="delivery_notes"
                            rows="2"
                            placeholder="Gate code, utensils request, or drop-off note…"
                            class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-orange-500 focus:outline-none"
                        >{{ old('delivery_notes') }}</textarea>
                    </div>
                </div>

                {{-- Payment Method --}}
                <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs space-y-4">
                    <h2 class="font-display text-xl font-bold text-stone-900">3. Payment Method</h2>
                    @php $payMethod = old('payment_method', 'card_demo'); @endphp
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 {{ $payMethod === 'card_demo' ? 'border-orange-500 bg-orange-50/60' : 'border-stone-200' }}">
                            <input type="radio" name="payment_method" value="card_demo" @checked($payMethod === 'card_demo') class="mt-1 accent-orange-600" />
                            <div>
                                <span class="block text-sm font-bold text-stone-900">💳 Instant Card Checkout</span>
                                <span class="text-xs text-stone-500">Demo payment marked paid immediately</span>
                            </div>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 {{ $payMethod === 'cod' ? 'border-orange-500 bg-orange-50/60' : 'border-stone-200' }}">
                            <input type="radio" name="payment_method" value="cod" @checked($payMethod === 'cod') class="mt-1 accent-orange-600" />
                            <div>
                                <span class="block text-sm font-bold text-stone-900">💵 Cash on Delivery / Pickup</span>
                                <span class="text-xs text-stone-500">Pay when your food arrives</span>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Summary Sidebar --}}
            <div class="lg:col-span-5">
                <div class="sticky top-24 rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs">
                    <h2 class="font-display text-xl font-bold text-stone-900">Order Summary ({{ $cartSummary['item_count'] }})</h2>

                    <ul class="mt-4 divide-y divide-stone-100">
                        @foreach($cartSummary['items'] as $item)
                            <li class="flex items-center justify-between gap-3 py-3 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-stone-900">{{ $item['quantity'] }}× {{ $item['name'] }}</p>
                                    @if($item['notes'])
                                        <p class="truncate text-xs text-orange-700">{{ $item['notes'] }}</p>
                                    @endif
                                </div>
                                <span class="font-semibold text-stone-900">{{ \App\Models\Order::formatMoney($item['line_total_cents']) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-4 space-y-2 border-t border-stone-100 pt-4 text-sm">
                        <div class="flex justify-between text-stone-600">
                            <dt>Subtotal</dt>
                            <dd>{{ \App\Models\Order::formatMoney($cartSummary['subtotal_cents']) }}</dd>
                        </div>
                        @if($cartSummary['discount_cents'] > 0)
                            <div class="flex justify-between text-emerald-700">
                                <dt>Promo ({{ $cartSummary['promo_code'] }})</dt>
                                <dd>−{{ \App\Models\Order::formatMoney($cartSummary['discount_cents']) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between text-stone-600">
                            <dt>Delivery Fee</dt>
                            <dd>{{ $cartSummary['delivery_fee_cents'] === 0 ? 'Free' : \App\Models\Order::formatMoney($cartSummary['delivery_fee_cents']) }}</dd>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <dt>Tax ({{ $cartSummary['tax_rate_percent'] }}%)</dt>
                            <dd>{{ \App\Models\Order::formatMoney($cartSummary['tax_cents']) }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-stone-200 pt-3 text-lg font-bold text-stone-900">
                            <dt>Total</dt>
                            <dd>{{ \App\Models\Order::formatMoney($cartSummary['total_cents']) }}</dd>
                        </div>
                    </dl>

                    <button type="submit" class="mt-6 flex w-full items-center justify-center rounded-xl bg-orange-600 px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700 cursor-pointer">
                        Place Order · {{ \App\Models\Order::formatMoney($cartSummary['total_cents']) }}
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
