@extends('layouts.app')

@section('title', 'Manage Orders — Savora Admin')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.nav', ['heading' => 'Order Queue'])

        <form method="GET" action="{{ route('admin.orders.index') }}" class="mb-6 flex flex-wrap items-center gap-3">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search order #, name, or email…"
                class="w-64 rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm focus:border-orange-500 focus:outline-none"
            />
            <select name="status" class="rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm font-medium text-stone-800">
                <option value="">All Statuses</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ $date }}" class="rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm font-medium text-stone-800" />
            <select name="hour" class="rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm font-medium text-stone-800">
                <option value="">All Hours</option>
                @foreach($hours as $h)
                    <option value="{{ $h }}" @selected($hour === $h)>{{ \App\Models\DishHourlyInventory::formatHourWindow($h) }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-600 cursor-pointer">
                Filter
            </button>
            @if($search || $status || $date || $hour !== null)
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-orange-600 hover:underline">Reset</a>
            @endif
        </form>

        <div class="space-y-4">
            @forelse($orders as $order)
                <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('orders.show', $order) }}" class="font-display text-lg font-bold text-stone-900 hover:text-orange-600">
                                    {{ $order->order_number }}
                                </a>
                                <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $order->status_badge_classes }}">
                                    {{ $order->status_label }}
                                </span>
                                <span class="rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-700">
                                    {{ ucfirst($order->fulfillment_type) }}
                                </span>
                                @if($order->slot_label)
                                    <span class="rounded-md bg-orange-50 border border-orange-200 px-2 py-0.5 text-xs font-semibold text-orange-800">
                                        🕒 {{ $order->slot_label }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-stone-500">
                                {{ $order->customer_name }} ({{ $order->customer_email }} · {{ $order->customer_phone }})
                                @if($order->delivery_address)
                                    · {{ $order->delivery_address }}
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center gap-4">
                            <span class="text-lg font-bold text-stone-900">{{ \App\Models\Order::formatMoney($order->total_cents) }}</span>
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-semibold text-stone-800">
                                    @foreach($statuses as $key => $label)
                                        <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-lg bg-orange-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-orange-700 cursor-pointer">
                                    Update
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2 border-t border-stone-100 pt-3">
                        @foreach($order->items as $item)
                            <span class="rounded-lg bg-stone-50 px-3 py-1 text-xs text-stone-700 border border-stone-200">
                                <strong>{{ $item->quantity }}×</strong> {{ $item->dish_name }}
                                @if($item->special_instructions)
                                    <em class="text-orange-700">({{ $item->special_instructions }})</em>
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-stone-200 bg-white p-12 text-center text-sm text-stone-500">
                    No orders match your filter.
                </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $orders->links() }}
        </div>
    </div>
@endsection
