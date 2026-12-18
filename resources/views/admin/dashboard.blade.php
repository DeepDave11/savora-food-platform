@extends('layouts.app')

@section('title', 'Kitchen Admin — ' . ($storeSettings['store_name'] ?? 'Savora'))

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.nav', ['heading' => 'Kitchen Dashboard'])

        {{-- KPI Cards --}}
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Revenue</p>
                <p class="mt-2 font-display text-3xl font-bold text-stone-900">{{ \App\Models\Order::formatMoney($totalRevenueCents) }}</p>
                <p class="mt-1 text-xs text-emerald-700">Excluding cancelled orders</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Active Kitchen Queue</p>
                <p class="mt-2 font-display text-3xl font-bold text-orange-600">{{ $activeOrdersCount }}</p>
                <p class="mt-1 text-xs text-stone-500">{{ $deliveredOrdersCount }} delivered orders</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Today's Sell-Through</p>
                <p class="mt-2 font-display text-3xl font-bold text-stone-900">{{ $sellThroughRate }}%</p>
                <p class="mt-1 text-xs text-stone-500">{{ $totalSoldToday }} / {{ $totalInitialToday }} hourly portions sold</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Live Menu Dishes</p>
                <p class="mt-2 font-display text-3xl font-bold text-stone-900">{{ $availableDishesCount }} / {{ $totalDishesCount }}</p>
                <p class="mt-1 text-xs text-stone-500">Across {{ $categoriesCount }} categories</p>
            </div>
        </div>

        {{-- Hour-Wise Revenue Chart + Low Stock Alerts --}}
        <div class="mt-8 grid gap-6 lg:grid-cols-12">
            <div class="lg:col-span-8 rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
                    <div>
                        <h2 class="font-display text-xl font-bold text-stone-900">Today's Revenue by Hour</h2>
                        <p class="text-xs text-stone-500">Orders &amp; portion demand across operating hours</p>
                    </div>
                    <a href="{{ route('admin.inventory.index') }}" class="text-xs font-semibold text-orange-600 hover:underline">Open Inventory Matrix →</a>
                </div>

                <div class="flex items-end gap-2 h-52 overflow-x-auto pb-2">
                    @foreach($hourlyStats as $bar)
                        @php
                            $heightPct = $bar['revenue_cents'] > 0
                                ? max(8, (int) round(($bar['revenue_cents'] / $maxRevenue) * 100))
                                : 3;
                        @endphp
                        <div class="flex flex-1 min-w-[38px] flex-col items-center h-full justify-end group" title="{{ $bar['window_label'] }}: {{ \App\Models\Order::formatMoney($bar['revenue_cents']) }} ({{ $bar['orders_count'] }} orders)">
                            <span class="mb-1 text-[10px] font-bold text-stone-700 opacity-0 group-hover:opacity-100 transition">
                                ${{ (int) round($bar['revenue_cents'] / 100) }}
                            </span>
                            <div
                                class="w-full max-w-[34px] rounded-t-lg transition-all {{ $bar['is_current'] ? 'bg-orange-600 ring-2 ring-orange-200' : ($bar['revenue_cents'] > 0 ? 'bg-stone-800 hover:bg-orange-500' : 'bg-stone-200') }}"
                                style="height: {{ $heightPct }}%"
                            ></div>
                            <span class="mt-2 text-[10px] font-semibold {{ $bar['is_current'] ? 'text-orange-700' : 'text-stone-500' }}">
                                {{ str_replace(' ', '', $bar['short_label']) }}
                            </span>
                            <span class="text-[9px] text-stone-400">{{ $bar['orders_count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-4 rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs flex flex-col">
                <div class="mb-4">
                    <h2 class="font-display text-lg font-bold text-stone-900">Low Stock This Hour</h2>
                    <p class="text-xs text-stone-500">{{ $defaultSlotLabel }}</p>
                </div>

                @if($lowStockSlots->isEmpty())
                    <div class="flex-1 flex flex-col items-center justify-center rounded-xl bg-emerald-50 p-6 text-center text-sm text-emerald-800">
                        <span class="text-2xl mb-1">✓</span>
                        <p class="font-semibold">All dishes well stocked</p>
                        <p class="text-xs opacity-80 mt-0.5">No low or sold-out alerts for this hour.</p>
                    </div>
                @else
                    <ul class="space-y-3 flex-1">
                        @foreach($lowStockSlots as $slot)
                            <li class="flex items-center justify-between gap-3 rounded-xl border border-stone-100 bg-stone-50 p-3">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-stone-900">{{ $slot->dish?->name }}</p>
                                    <p class="text-[11px] font-semibold {{ $slot->is_sold_out ? 'text-rose-600' : 'text-amber-700' }}">
                                        {{ $slot->is_sold_out ? 'Sold out' : "Only {$slot->remaining_quantity} left" }} ({{ $slot->sold_quantity }}/{{ $slot->initial_quantity }})
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('admin.inventory.slot') }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="dish_id" value="{{ $slot->dish_id }}" />
                                    <input type="hidden" name="inventory_date" value="{{ $defaultSlot['date'] }}" />
                                    <input type="hidden" name="hour" value="{{ $defaultSlot['hour'] }}" />
                                    <input type="hidden" name="delta" value="5" />
                                    <button type="submit" class="rounded-lg bg-orange-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-orange-700 cursor-pointer">
                                        +5 Stock
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- Recent Orders Table --}}
        <div class="mt-8 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xs">
            <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                <h2 class="font-display text-xl font-bold text-stone-900">Recent Orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-orange-600 hover:underline">Manage All Orders →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50 text-xs font-semibold uppercase text-stone-500">
                        <tr>
                            <th class="px-6 py-3">Order</th>
                            <th class="px-6 py-3">Slot</th>
                            <th class="px-6 py-3">Customer</th>
                            <th class="px-6 py-3">Items</th>
                            <th class="px-6 py-3">Total</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($recentOrders as $order)
                            <tr class="hover:bg-stone-50/70">
                                <td class="px-6 py-4 font-semibold text-stone-900">
                                    <a href="{{ route('orders.show', $order) }}" class="hover:text-orange-600">{{ $order->order_number }}</a>
                                    <span class="block text-xs font-normal text-stone-500">{{ ucfirst($order->fulfillment_type) }}</span>
                                </td>
                                <td class="px-6 py-4 text-xs font-medium text-stone-700">
                                    {{ $order->slot_label ?? '—' }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-medium text-stone-900">{{ $order->customer_name }}</span>
                                    <span class="block text-xs text-stone-500">{{ $order->customer_email }}</span>
                                </td>
                                <td class="px-6 py-4 text-xs text-stone-600">
                                    {{ $order->items->sum('quantity') }} items
                                </td>
                                <td class="px-6 py-4 font-semibold text-stone-900">
                                    {{ \App\Models\Order::formatMoney($order->total_cents) }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $order->status_badge_classes }}">
                                        {{ $order->status_label }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="inline-flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="rounded-lg border border-stone-300 bg-white px-2.5 py-1 text-xs font-medium text-stone-800">
                                            @foreach(\App\Models\Order::STATUSES as $key => $label)
                                                <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1 text-xs font-semibold text-white hover:bg-orange-600 cursor-pointer">
                                            Save
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
