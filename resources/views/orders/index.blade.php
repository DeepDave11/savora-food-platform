@extends('layouts.app')

@section('title', 'My Orders — Savora Kitchen')

@section('content')
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="font-display text-3xl font-bold text-stone-900">My Orders</h1>
                <p class="mt-1 text-sm text-stone-500">Track active deliveries and revisit past meals.</p>
            </div>
            <a href="{{ route('home') }}" class="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                Order Again
            </a>
        </div>

        @if($orders->isEmpty())
            <div class="mt-8 rounded-2xl border border-stone-200 bg-white p-12 text-center">
                <p class="text-3xl">📦</p>
                <h2 class="mt-3 font-display text-xl font-bold text-stone-900">No orders yet</h2>
                <p class="mt-1 text-sm text-stone-500">Place your first order from today’s menu.</p>
            </div>
        @else
            <div class="mt-6 space-y-4">
                @foreach($orders as $order)
                    <a href="{{ route('orders.show', $order) }}" class="block rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs transition hover:border-orange-300 hover:shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-3">
                                    <span class="font-display text-lg font-bold text-stone-900">{{ $order->order_number }}</span>
                                    <span class="rounded-full border px-3 py-0.5 text-xs font-semibold {{ $order->status_badge_classes }}">{{ $order->status_label }}</span>
                                </div>
                                <p class="mt-1 text-xs text-stone-500">
                                    {{ $order->created_at->format('M j, Y · g:i A') }} ·
                                    {{ $order->items->sum('quantity') }} {{ Str::plural('item', $order->items->sum('quantity')) }} ·
                                    {{ ucfirst($order->fulfillment_type) }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-lg font-bold text-stone-900">{{ \App\Models\Order::formatMoney($order->total_cents) }}</p>
                                <span class="text-xs font-semibold text-orange-600">View Receipt →</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
@endsection
