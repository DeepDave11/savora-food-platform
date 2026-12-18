@extends('layouts.app')

@section('title', ($storeSettings['store_name'] ?? 'Savora') . ' — Fresh Chef-Crafted Food Delivery & Pickup')

@section('content')
    @php
        $freeThresholdLabel = \App\Models\Order::formatMoney((int) ($storeSettings['free_delivery_threshold_cents'] ?? 3500));
        $deliveryFeeLabel = \App\Models\Order::formatMoney((int) ($storeSettings['delivery_fee_cents'] ?? 399));
    @endphp

    {{-- Hero Section (shown on default storefront view) --}}
    @if(! $activeCategory && ! $search && ! $dietary)
    <section class="relative overflow-hidden border-b border-stone-200/80 bg-gradient-to-br from-[#FFF8F0] via-[#FAF7F2] to-[#FDEAD7]">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:px-8 lg:py-16">
            <div class="lg:col-span-7">
                <div class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-orange-700 shadow-2xs">
                    <span class="h-2 w-2 rounded-full {{ $isKitchenOpen ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    {{ $isKitchenOpen ? ($storeSettings['hero_badge_open'] ?? 'Kitchen open') : ($storeSettings['hero_badge_closed'] ?? 'Pre-order for next open hour') }}
                </div>

                <h1 class="mt-5 font-display text-4xl font-bold tracking-tight text-stone-900 sm:text-5xl lg:text-6xl leading-[1.08]">
                    Real ingredients.<br>
                    <span class="text-orange-600">Delivered hot</span> to your door.
                </h1>

                <p class="mt-4 max-w-xl text-base leading-relaxed text-stone-600 sm:text-lg">
                    {{ $storeSettings['tagline'] ?? 'Order chef-crafted harvest bowls, wood-fired pizzas, and handmade pastas prepared fresh every hour.' }}
                </p>

                {{-- Search Bar --}}
                <form method="GET" action="{{ route('home') }}" class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search salmon bowl, hot honey pizza, matcha…"
                            class="w-full rounded-xl border border-stone-300 bg-white py-3.5 pl-11 pr-4 text-sm text-stone-900 placeholder:text-stone-400 shadow-xs focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20"
                        />
                    </div>
                    <button type="submit" class="rounded-xl bg-stone-900 px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 cursor-pointer">
                        Find Food
                    </button>
                </form>

                {{-- Quick Fulfillment Toggle --}}
                <div class="mt-5 flex flex-wrap items-center gap-3 text-xs">
                    <span class="font-semibold text-stone-500">Order Mode:</span>
                    <form method="POST" action="{{ route('cart.fulfillment') }}" class="inline-flex rounded-xl border border-stone-200 bg-white p-1 shadow-2xs">
                        @csrf
                        <button
                            type="submit"
                            name="fulfillment_type"
                            value="delivery"
                            class="rounded-lg px-3 py-1.5 font-semibold transition cursor-pointer {{ $cartSummary['fulfillment_type'] === 'delivery' ? 'bg-orange-600 text-white' : 'text-stone-600 hover:text-stone-900' }}"
                        >
                            🛵 Delivery ({{ $deliveryFeeLabel }} · Free {{ $freeThresholdLabel }}+)
                        </button>
                        <button
                            type="submit"
                            name="fulfillment_type"
                            value="pickup"
                            class="rounded-lg px-3 py-1.5 font-semibold transition cursor-pointer {{ $cartSummary['fulfillment_type'] === 'pickup' ? 'bg-orange-600 text-white' : 'text-stone-600 hover:text-stone-900' }}"
                        >
                            🛍️ Pickup (Free)
                        </button>
                    </form>
                </div>
            </div>

            {{-- Featured Spotlight Grid --}}
            <div class="lg:col-span-5">
                <div class="grid grid-cols-2 gap-4">
                    @foreach($featuredDishes->take(4) as $index => $dish)
                        @php $fStock = $stockMap[$dish->id] ?? null; @endphp
                        <a href="{{ route('dishes.show', $dish->slug) }}" class="group relative overflow-hidden rounded-2xl border border-white/80 bg-white p-2.5 shadow-md transition hover:-translate-y-1 {{ $index % 2 === 1 ? 'sm:translate-y-4' : '' }}">
                            <div class="aspect-[4/3] overflow-hidden rounded-xl bg-orange-50 relative">
                                <img
                                    src="{{ $dish->image_url }}"
                                    alt="{{ $dish->name }}"
                                    onerror="this.onerror=null;this.src='/images/fallback-food.svg';"
                                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                />
                                @if($fStock)
                                    <span data-featured-stock="{{ $dish->id }}" class="absolute bottom-1.5 left-1.5 rounded-full bg-white/95 px-2 py-0.5 text-[10px] font-bold shadow-2xs {{ $fStock['status'] === 'available' ? 'text-emerald-700' : ($fStock['status'] === 'low' ? 'text-amber-700' : 'text-rose-700') }}">
                                        {{ $fStock['remaining_quantity'] > 0 ? $fStock['remaining_quantity'].' left' : 'Sold out' }}
                                    </span>
                                @endif
                            </div>
                            <div class="mt-2.5 px-1">
                                <p class="truncate text-xs font-bold text-stone-900">{{ $dish->name }}</p>
                                <div class="mt-0.5 flex items-center justify-between text-xs">
                                    <span class="font-semibold text-orange-600">{{ $dish->formatted_price }}</span>
                                    <span class="text-stone-500">★ {{ number_format($dish->rating, 1) }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @else
    <section class="border-b border-stone-200/80 bg-white/70">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-orange-600">Filtered Menu</p>
                <h1 class="font-display text-2xl font-bold text-stone-900">
                    {{ $categories->firstWhere('slug', $activeCategory)?->name ?? 'Search & Dietary Results' }}
                </h1>
            </div>
            <form method="GET" action="{{ route('home') }}" class="flex w-full max-w-md gap-2">
                @if($activeCategory) <input type="hidden" name="category" value="{{ $activeCategory }}"> @endif
                @if($dietary) <input type="hidden" name="dietary" value="{{ $dietary }}"> @endif
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search dishes…"
                    class="flex-1 rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm text-stone-900 focus:border-orange-500 focus:outline-none"
                />
                <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-600 cursor-pointer">
                    Search
                </button>
            </form>
        </div>
    </section>
    @endif

    {{-- Live Hour-Wise Inventory Slot Selector Bar --}}
    <section class="border-b border-stone-200 bg-white/90">
        <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-100 text-base">🕒</span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-orange-700">Live Hour-Wise Inventory</p>
                        <p class="text-xs text-stone-600">
                            Showing stock for <strong data-active-slot-label>{{ $slotLabel }}</strong>
                            · <span id="live-sync-status" class="text-emerald-700 font-medium">Live</span>
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('cart.slot') }}" data-slot-form class="flex flex-wrap items-center gap-2">
                    @csrf
                    <label for="slot-select-combined" class="text-xs font-semibold text-stone-600">Choose Hour:</label>
                    <select
                        id="slot-select-combined"
                        data-slot-picker
                        class="rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2 text-xs font-semibold text-stone-900 focus:border-orange-500 focus:outline-none"
                    >
                        @foreach($slotOptions as $dayGroup)
                            <optgroup label="{{ $dayGroup['label'] }} ({{ $dayGroup['date'] }})">
                                @foreach($dayGroup['hours'] as $h)
                                    <option
                                        value="{{ $h['date'] }}|{{ $h['hour'] }}"
                                        @selected($slot['date'] === $h['date'] && $slot['hour'] === $h['hour'])
                                    >
                                        {{ $h['full_label'] }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <input type="hidden" name="slot_date" value="{{ $slot['date'] }}" />
                    <input type="hidden" name="slot_hour" value="{{ $slot['hour'] }}" />
                    <button type="submit" class="rounded-xl bg-stone-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-orange-600 cursor-pointer">
                        Apply Slot
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- Category & Dietary Filter Bar --}}
    <section class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('home', array_filter(['search' => $search, 'dietary' => $dietary, 'sort' => $sort !== 'featured' ? $sort : null])) }}"
                    class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition {{ $activeCategory === '' ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-200 bg-white text-stone-700 hover:border-orange-300' }}"
                >
                    <span>✨ All Dishes</span>
                </a>
                @foreach($categories as $category)
                    <a
                        href="{{ route('home', array_filter(['category' => $category->slug, 'search' => $search, 'dietary' => $dietary, 'sort' => $sort !== 'featured' ? $sort : null])) }}"
                        class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition {{ $activeCategory === $category->slug ? 'border-orange-600 bg-orange-600 text-white shadow-xs' : 'border-stone-200 bg-white text-stone-700 hover:border-orange-300' }}"
                    >
                        <span>{{ $category->icon }}</span>
                        <span>{{ $category->name }}</span>
                        <span class="text-xs opacity-75">({{ $category->dishes_count }})</span>
                    </a>
                @endforeach
            </div>

            {{-- Sort Dropdown --}}
            <form method="GET" action="{{ route('home') }}" class="flex items-center gap-2">
                @if($activeCategory) <input type="hidden" name="category" value="{{ $activeCategory }}"> @endif
                @if($search) <input type="hidden" name="search" value="{{ $search }}"> @endif
                @if($dietary) <input type="hidden" name="dietary" value="{{ $dietary }}"> @endif
                <label for="sort-select" class="text-xs font-semibold text-stone-500">Sort:</label>
                <select id="sort-select" name="sort" onchange="this.form.submit()" class="rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-700 focus:border-orange-500 focus:outline-none">
                    <option value="featured" @selected($sort === 'featured')>Chef's Featured</option>
                    <option value="rating" @selected($sort === 'rating')>Highest Rated</option>
                    <option value="fastest" @selected($sort === 'fastest')>Fastest Prep</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                </select>
            </form>
        </div>

        {{-- Dietary Pills --}}
        <div class="mt-4 flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-stone-500 mr-1">Dietary:</span>
            @foreach($dietaryOptions as $option)
                @php
                    $isActiveDietary = $dietary === $option;
                    $params = array_filter([
                        'category' => $activeCategory,
                        'search' => $search,
                        'dietary' => $isActiveDietary ? null : $option,
                        'sort' => $sort !== 'featured' ? $sort : null,
                    ]);
                @endphp
                <a
                    href="{{ route('home', $params) }}"
                    class="rounded-lg border px-3 py-1 text-xs font-medium transition {{ $isActiveDietary ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-emerald-300' }}"
                >
                    {{ $option }}
                </a>
            @endforeach

            @if($activeCategory || $search || $dietary || $sort !== 'featured')
                <a href="{{ route('home') }}" class="ml-2 text-xs font-semibold text-orange-600 hover:underline">
                    Reset filters
                </a>
            @endif
        </div>
    </section>

    {{-- Dish Grid --}}
    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" data-inventory-live-container>
        <div class="mb-6 flex items-baseline justify-between">
            <h2 class="font-display text-2xl font-bold text-stone-900">
                @if($activeCategory)
                    {{ $categories->firstWhere('slug', $activeCategory)?->name ?? 'Menu' }}
                @elseif($search)
                    Results for “{{ $search }}”
                @else
                    Fresh on Today’s Menu
                @endif
            </h2>
            <span class="text-xs font-medium text-stone-500">{{ $dishes->count() }} {{ Str::plural('dish', $dishes->count()) }}</span>
        </div>

        @if($dishes->isEmpty())
            <div class="rounded-2xl border border-stone-200 bg-white p-12 text-center">
                <p class="text-3xl">🥣</p>
                <h3 class="mt-3 font-display text-xl font-bold text-stone-900">No dishes match those filters</h3>
                <p class="mt-1 text-sm text-stone-500">Try clearing your search or picking another category.</p>
                <a href="{{ route('home') }}" class="mt-5 inline-flex rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                    View Full Menu
                </a>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($dishes as $dish)
                    <x-dish-card :dish="$dish" :stock="$stockMap[$dish->id] ?? null" />
                @endforeach
            </div>
        @endif
    </section>
@endsection
