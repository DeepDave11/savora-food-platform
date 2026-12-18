@extends('layouts.app')

@section('title', 'Track Your Order — Savora Kitchen')

@section('content')
    <div class="mx-auto max-w-lg px-4 py-14 sm:px-6">
        <div class="rounded-3xl border border-stone-200 bg-white p-8 shadow-2xs">
            <h1 class="font-display text-3xl font-bold text-stone-900">Track Your Order</h1>
            <p class="mt-2 text-sm text-stone-500">Enter your order number and the email used at checkout to see live kitchen progress.</p>

            <form method="POST" action="{{ route('orders.track.lookup') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="order_number" class="block text-xs font-semibold text-stone-700">Order Number</label>
                    <input
                        id="order_number"
                        type="text"
                        name="order_number"
                        value="{{ old('order_number') }}"
                        placeholder="e.g. SAV-10415"
                        required
                        class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm uppercase text-stone-900 focus:border-orange-500 focus:outline-none"
                    />
                    @error('order_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="customer_email" class="block text-xs font-semibold text-stone-700">Checkout Email</label>
                    <input
                        id="customer_email"
                        type="email"
                        name="customer_email"
                        value="{{ old('customer_email') }}"
                        placeholder="maya.lin@example.com"
                        required
                        class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-orange-500 focus:outline-none"
                    />
                </div>

                <button type="submit" class="w-full rounded-xl bg-orange-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 cursor-pointer">
                    Find Order
                </button>
            </form>

            <div class="mt-6 rounded-xl bg-stone-50 p-4 text-xs text-stone-600">
                <p class="font-semibold text-stone-800">Try a seeded sample order:</p>
                <p class="mt-1">Order: <span class="font-mono font-semibold">SAV-10415</span> · Email: <span class="font-mono">maya.lin@example.com</span></p>
            </div>
        </div>
    </div>
@endsection
