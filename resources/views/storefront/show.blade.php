@extends('layouts.app')

@section('title', $dish->name . ' — ' . ($storeSettings['store_name'] ?? 'Savora') . ' Kitchen')

@section('content')
    @php
        $remaining = $slotStock ? (int) $slotStock['remaining_quantity'] : 0;
        $status = $slotStock['status'] ?? 'sold_out';
        $isSoldOut = $status === 'sold_out' || $status === 'paused';
        $maxQty = max(1, min(10, $remaining));
    @endphp
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8" data-inventory-live-container>
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-stone-600 hover:text-orange-600">
            ← Back to Menu
        </a>

        <div class="mt-6 grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
                    <img
                        src="{{ $dish->image_url }}"
                        alt="{{ $dish->name }}"
                        onerror="this.onerror=null;this.src='/images/fallback-food.svg';"
                        class="aspect-[4/3] w-full object-cover"
                    />
                </div>
            </div>

            <div class="lg:col-span-6 flex flex-col">
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                    <span class="rounded-full bg-orange-100 px-3 py-1 text-orange-800">
                        {{ $dish->category?->icon }} {{ $dish->category?->name }}
                    </span>
                    <span class="text-stone-600">★ {{ number_format($dish->rating, 2) }} ({{ $dish->reviews_count }} reviews)</span>
                    <span data-stock-badge="{{ $dish->id }}" class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 font-bold {{ $status === 'available' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($status === 'low' ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-rose-50 text-rose-800 border-rose-200') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $status === 'available' ? 'bg-emerald-500' : ($status === 'low' ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
                        <span>
                            {{ $status === 'available' ? "{$remaining} left" : ($status === 'low' ? "Only {$remaining} left!" : ($status === 'paused' ? 'Paused this hour' : 'Sold out this hour')) }}
                        </span>
                    </span>
                </div>

                <h1 class="mt-3 font-display text-3xl font-bold text-stone-900 sm:text-4xl">{{ $dish->name }}</h1>
                @if($dish->subtitle)
                    <p class="mt-2 text-base font-medium text-stone-600">{{ $dish->subtitle }}</p>
                @endif

                <div class="mt-5 flex items-baseline gap-3">
                    <span class="text-3xl font-bold text-stone-900">{{ $dish->formatted_price }}</span>
                    @if($dish->formatted_compare_at)
                        <span class="text-base text-stone-400 line-through">{{ $dish->formatted_compare_at }}</span>
                    @endif
                </div>

                <div class="mt-5 flex flex-wrap gap-3 text-xs font-medium text-stone-600">
                    <span class="rounded-lg border border-stone-200 bg-white px-3 py-1.5">⏱ Prep: {{ $dish->prep_time_minutes }} min</span>
                    @if($dish->calories)
                        <span class="rounded-lg border border-stone-200 bg-white px-3 py-1.5">🔥 {{ $dish->calories }} kcal</span>
                    @endif
                    @foreach($dish->dietary_tags ?? [] as $tag)
                        <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-emerald-800">{{ $tag }}</span>
                    @endforeach
                </div>

                <p class="mt-6 text-sm leading-relaxed text-stone-600">{{ $dish->description }}</p>

                {{-- Hourly Availability Strip --}}
                <div class="mt-6 rounded-2xl border border-stone-200 bg-white p-4 shadow-2xs">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-stone-700">Hourly Availability ({{ $slot['date'] }})</p>
                        <span class="text-[11px] text-stone-500">Selected: <strong data-active-slot-label>{{ $slotLabel }}</strong></span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($dayStrip as $hSlot)
                            @php
                                $isSelected = $hSlot['hour'] === $slot['hour'];
                                $hColor = match ($hSlot['status']) {
                                    'available' => 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:border-emerald-400',
                                    'low' => 'border-amber-300 bg-amber-50 text-amber-900 hover:border-amber-500',
                                    'paused' => 'border-stone-200 bg-stone-100 text-stone-400',
                                    default => 'border-rose-200 bg-rose-50 text-rose-700',
                                };
                            @endphp
                            <a
                                href="{{ route('dishes.show', ['dish' => $dish->slug, 'slot_date' => $slot['date'], 'slot_hour' => $hSlot['hour']]) }}"
                                class="rounded-xl border px-2.5 py-1.5 text-center transition {{ $hColor }} {{ $isSelected ? 'ring-2 ring-orange-500 font-bold' : '' }}"
                            >
                                <span class="block text-[11px] leading-tight">{{ \App\Models\DishHourlyInventory::formatHourShort($hSlot['hour']) }}</span>
                                <span class="block text-[10px] opacity-85">{{ $hSlot['remaining_quantity'] > 0 ? $hSlot['remaining_quantity'].' left' : '0' }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <form method="POST" action="{{ route('cart.add', $dish) }}" data-ajax-add-cart class="mt-6 space-y-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                    @csrf
                    <div>
                        <label for="notes" class="block text-xs font-semibold uppercase tracking-wide text-stone-700">Special Kitchen Instructions (Optional)</label>
                        <input
                            id="notes"
                            type="text"
                            name="notes"
                            maxlength="250"
                            placeholder="e.g. Dressing on the side, extra chili oil, no onions…"
                            class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20"
                        />
                    </div>

                    <div class="flex items-center gap-4">
                        <div>
                            <label for="quantity" class="sr-only">Quantity</label>
                            <select id="quantity" name="quantity" @disabled($isSoldOut) class="rounded-xl border border-stone-300 bg-stone-50 px-4 py-3 text-sm font-semibold text-stone-900 focus:border-orange-500 focus:outline-none">
                                @for($i = 1; $i <= $maxQty; $i++)
                                    <option value="{{ $i }}">Qty: {{ $i }}</option>
                                @endfor
                            </select>
                        </div>

                        <button
                            type="submit"
                            data-stock-button="{{ $dish->id }}"
                            @disabled($isSoldOut)
                            class="flex-1 rounded-xl px-6 py-3 text-sm font-semibold shadow-sm transition {{ $isSoldOut ? 'bg-stone-200 text-stone-500 cursor-not-allowed' : 'bg-orange-600 text-white hover:bg-orange-700 cursor-pointer' }}"
                        >
                            {{ $isSoldOut ? 'Sold Out for This Hour' : 'Add to Bag · ' . $dish->formatted_price }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if($relatedDishes->isNotEmpty())
            <section class="mt-16">
                <h2 class="font-display text-2xl font-bold text-stone-900">Pairs Great With</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($relatedDishes as $related)
                        <x-dish-card :dish="$related" :stock="$stockMap[$related->id] ?? null" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
