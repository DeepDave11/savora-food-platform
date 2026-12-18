@extends('layouts.app')

@section('title', 'Order ' . $order->order_number . ' — Savora Kitchen')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8" data-order-live-status="{{ route('orders.status', $order) }}" data-order-number="{{ $order->order_number }}">
        <div class="rounded-3xl border border-stone-200 bg-white p-6 sm:p-8 shadow-2xs">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-100 pb-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-orange-600">
                        Order Receipt &amp; Live Status · <span data-order-sync-label class="text-emerald-700">Auto-updating</span>
                    </p>
                    <h1 class="mt-1 font-display text-3xl font-bold text-stone-900">{{ $order->order_number }}</h1>
                    <p class="mt-1 text-sm text-stone-500">
                        Placed {{ $order->created_at->format('M j, Y · g:i A') }} ·
                        {{ ucfirst($order->fulfillment_type) }}
                        @if($order->slot_label)
                            · <strong class="text-stone-800">{{ $order->slot_label }}</strong>
                        @endif
                    </p>
                </div>
                <span data-order-status-badge class="inline-flex items-center rounded-full border px-4 py-1.5 text-xs font-bold {{ $order->status_badge_classes }}">
                    {{ $order->status_label }}
                </span>
            </div>

            {{-- Progress Steps --}}
            @if($order->status !== 'cancelled')
                @php
                    $steps = \App\Models\Order::PROGRESS_STEPS;
                    $currentIdx = array_search($order->status, $steps, true);
                    $currentIdx = $currentIdx === false ? 0 : $currentIdx;
                @endphp
                <div class="my-8 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    @foreach($steps as $idx => $stepKey)
                        @php $done = $idx <= $currentIdx; @endphp
                        <div class="rounded-xl border p-3 text-center {{ $done ? 'border-orange-300 bg-orange-50' : 'border-stone-200 bg-stone-50 opacity-60' }}" data-order-step="{{ $idx }}">
                            <div data-order-step-circle class="mx-auto flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold {{ $done ? 'bg-orange-600 text-white' : 'bg-stone-200 text-stone-600' }}">
                                {{ $done ? '✓' : $idx + 1 }}
                            </div>
                            <p data-order-step-label class="mt-2 text-xs font-semibold {{ $done ? 'text-stone-900' : 'text-stone-500' }}">
                                {{ \App\Models\Order::STATUSES[$stepKey] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Customer & Fulfillment Info --}}
            <div class="grid gap-6 rounded-2xl bg-stone-50 p-5 sm:grid-cols-2 text-sm">
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Customer</h2>
                    <p class="mt-1.5 font-semibold text-stone-900">{{ $order->customer_name }}</p>
                    <p class="text-stone-600">{{ $order->customer_email }}</p>
                    <p class="text-stone-600">{{ $order->customer_phone }}</p>
                </div>
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                        {{ $order->fulfillment_type === 'delivery' ? 'Delivery Destination' : 'Kitchen Pickup' }}
                    </h2>
                    @if($order->fulfillment_type === 'delivery')
                        <p class="mt-1.5 font-medium text-stone-900">{{ $order->delivery_address }}</p>
                    @else
                        <p class="mt-1.5 font-medium text-stone-900">{{ $storeSettings['store_name'] ?? 'Savora' }} Kitchen Counter · {{ $storeSettings['kitchen_address'] ?? '100 Culinary Plaza, Austin, TX' }}</p>
                    @endif
                    @if($order->delivery_notes)
                        <p class="mt-1 text-xs text-stone-500">Notes: {{ $order->delivery_notes }}</p>
                    @endif
                    <p class="mt-2 text-xs font-medium text-stone-600">
                        Payment: {{ $order->payment_method === 'card_demo' ? 'Card Checkout' : 'Cash on Delivery' }}
                        ({{ ucfirst($order->payment_status) }})
                    </p>
                </div>
            </div>

            {{-- Line Items --}}
            <div class="mt-8">
                <h2 class="font-display text-lg font-bold text-stone-900">Dishes Ordered</h2>
                <ul class="mt-3 divide-y divide-stone-100 border-y border-stone-200">
                    @foreach($order->items as $item)
                        <li class="flex items-center justify-between gap-4 py-3.5 text-sm">
                            <div>
                                <p class="font-semibold text-stone-900">{{ $item->quantity }}× {{ $item->dish_name }}</p>
                                <p class="text-xs text-stone-500">{{ \App\Models\Order::formatMoney($item->unit_price_cents) }} each</p>
                                @if($item->special_instructions)
                                    <p class="mt-0.5 text-xs text-orange-700">Note: {{ $item->special_instructions }}</p>
                                @endif
                            </div>
                            <span class="font-semibold text-stone-900">{{ \App\Models\Order::formatMoney($item->line_total_cents) }}</span>
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-5 ml-auto max-w-xs space-y-2 text-sm">
                    <div class="flex justify-between text-stone-600">
                        <dt>Subtotal</dt>
                        <dd>{{ \App\Models\Order::formatMoney($order->subtotal_cents) }}</dd>
                    </div>
                    @if($order->discount_cents > 0)
                        <div class="flex justify-between text-emerald-700">
                            <dt>Discount ({{ $order->promo_code }})</dt>
                            <dd>−{{ \App\Models\Order::formatMoney($order->discount_cents) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between text-stone-600">
                        <dt>Delivery Fee</dt>
                        <dd>{{ $order->delivery_fee_cents === 0 ? 'Free' : \App\Models\Order::formatMoney($order->delivery_fee_cents) }}</dd>
                    </div>
                    <div class="flex justify-between text-stone-600">
                        <dt>Tax</dt>
                        <dd>{{ \App\Models\Order::formatMoney($order->tax_cents) }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-stone-200 pt-2.5 text-base font-bold text-stone-900">
                        <dt>Total</dt>
                        <dd>{{ \App\Models\Order::formatMoney($order->total_cents) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-stone-100 pt-6">
                <a href="{{ route('home') }}" class="rounded-xl bg-stone-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">
                    Order More Food
                </a>
                @auth
                    <a href="{{ route('orders.my') }}" class="text-sm font-semibold text-orange-600 hover:underline">
                        View All My Orders →
                    </a>
                @endauth
            </div>
        </div>
    </div>
@endsection
