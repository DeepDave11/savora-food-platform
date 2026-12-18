@php
    $summary = $cartSummary ?? app(\App\Services\CartService::class)->summary();
    $settings = $storeSettings ?? \App\Models\StoreSetting::allCached();
    $promos = $activePromoCodes ?? collect();
    $brandName = $settings['store_name'] ?? 'Savora';
    $brandSubtitle = $settings['store_subtitle'] ?? 'ARTISAN KITCHEN';
    $pollSeconds = max(5, (int) ($settings['auto_poll_seconds'] ?? 20));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="savora-poll-seconds" content="{{ $pollSeconds }}">
    <meta name="savora-slot-date" content="{{ $summary['slot_date'] }}">
    <meta name="savora-slot-hour" content="{{ $summary['slot_hour'] }}">
    <title>@yield('title', $brandName . ' — Chef-Crafted Food Delivery & Pickup')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:500,600,700|plus-jakarta-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-[#FAF7F2] text-stone-900 font-sans">
    {{-- Dynamic announcement bar --}}
    @if(!empty($settings['announcement_enabled']))
        <div class="bg-stone-900 text-stone-100 text-xs py-2 px-4 text-center">
            <span class="font-medium text-orange-300">Free delivery</span>
            on orders over {{ \App\Models\Order::formatMoney((int) ($settings['free_delivery_threshold_cents'] ?? 3500)) }}
            @if(!empty($settings['announcement_text']))
                · {{ $settings['announcement_text'] }}
            @endif
            @if($promos->isNotEmpty())
                · Code
                <span class="mx-1 rounded bg-stone-800 px-1.5 py-0.5 font-mono text-orange-200">{{ $promos->first()->code }}</span>
            @endif
        </div>
    @endif

    {{-- Main Navigation --}}
    <header class="sticky top-0 z-30 border-b border-stone-200/80 bg-[#FAF7F2]/95 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
            <div class="flex items-center gap-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-600 text-lg text-white shadow-sm transition group-hover:bg-orange-700">🔥</span>
                    <div>
                        <span class="block font-display text-xl font-bold tracking-tight text-stone-900 leading-none">{{ $brandName }}</span>
                        <span class="block text-[11px] font-medium text-stone-500 tracking-wide">{{ $brandSubtitle }}</span>
                    </div>
                </a>

                <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-stone-600">
                    <a href="{{ route('home') }}" class="transition hover:text-orange-600 {{ request()->routeIs('home') ? 'text-orange-600 font-semibold' : '' }}">Menu</a>
                    <a href="{{ route('orders.track') }}" class="transition hover:text-orange-600 {{ request()->routeIs('orders.track') ? 'text-orange-600 font-semibold' : '' }}">Track Order</a>
                    @auth
                        <a href="{{ route('orders.my') }}" class="transition hover:text-orange-600 {{ request()->routeIs('orders.my') ? 'text-orange-600 font-semibold' : '' }}">My Orders</a>
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900 hover:bg-amber-200">
                                <span>Kitchen Admin</span>
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>

            <div class="flex items-center gap-3">
                <span data-active-slot-pill class="hidden lg:inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 shadow-2xs">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    <span data-active-slot-label>{{ $summary['slot_label'] }}</span>
                </span>

                @auth
                    <div class="hidden sm:flex items-center gap-3">
                        <span class="text-xs font-medium text-stone-600">Hi, <strong class="text-stone-900">{{ auth()->user()->name }}</strong></span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 transition hover:bg-stone-100 cursor-pointer">
                                Sign out
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden sm:inline-flex rounded-lg border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:bg-stone-100">
                        Sign in
                    </a>
                @endauth

                <button type="button" data-open-cart class="relative inline-flex items-center gap-2.5 rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 cursor-pointer">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span>Bag</span>
                    <span data-cart-count class="{{ $summary['item_count'] === 0 ? 'hidden' : '' }} inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-orange-500 px-1.5 text-xs font-bold text-white">
                        {{ $summary['item_count'] }}
                    </span>
                </button>
            </div>
        </div>
    </header>

    {{-- Flash Messages --}}
    @if(session('success') || session('error'))
        <div class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                    <span>{{ session('error') }}</span>
                </div>
            @endif
        </div>
    @endif

    {{-- Page Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Dynamic Footer --}}
    <footer class="mt-16 border-t border-stone-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-8 md:grid-cols-4">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-600 text-sm text-white">🔥</span>
                        <span class="font-display text-lg font-bold text-stone-900">{{ $brandName }} Kitchen</span>
                    </div>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-stone-500">
                        {{ $settings['tagline'] ?? '' }}
                    </p>
                    <p class="mt-2 text-xs text-stone-500">
                        Hours: {{ \App\Models\DishHourlyInventory::formatHourShort((int) ($settings['open_hour'] ?? 10)) }} – {{ \App\Models\DishHourlyInventory::formatHourShort((int) ($settings['close_hour'] ?? 22)) }}
                        · {{ $settings['kitchen_address'] ?? '' }}
                    </p>
                </div>
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-900">Explore</h3>
                    <ul class="mt-3 space-y-2 text-sm text-stone-600">
                        <li><a href="{{ route('home') }}" class="hover:text-orange-600">Full Menu</a></li>
                        <li><a href="{{ route('cart.index') }}" class="hover:text-orange-600">Your Bag</a></li>
                        <li><a href="{{ route('orders.track') }}" class="hover:text-orange-600">Track an Order</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-900">Account</h3>
                    <ul class="mt-3 space-y-2 text-sm text-stone-600">
                        @auth
                            <li><a href="{{ route('orders.my') }}" class="hover:text-orange-600">Order History</a></li>
                            @if(auth()->user()->isAdmin())
                                <li><a href="{{ route('admin.dashboard') }}" class="hover:text-orange-600">Kitchen Admin</a></li>
                                <li><a href="{{ route('admin.inventory.index') }}" class="hover:text-orange-600">Hourly Inventory</a></li>
                            @endif
                        @else
                            <li><a href="{{ route('login') }}" class="hover:text-orange-600">Sign In</a></li>
                            <li><a href="{{ route('register') }}" class="hover:text-orange-600">Create Account</a></li>
                        @endauth
                    </ul>
                </div>
            </div>
            <div class="mt-10 border-t border-stone-100 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-stone-400">
                <p>© {{ date('Y') }} {{ $brandName }} Kitchen. Live hour-wise inventory powered by Laravel 12.</p>
                @if($promos->isNotEmpty())
                    <p>
                        Active promo codes:
                        @foreach($promos as $promo)
                            <span class="font-mono text-stone-600">{{ $promo->code }}</span>@if(! $loop->last) · @endif
                        @endforeach
                    </p>
                @endif
            </div>
        </div>
    </footer>

    {{-- Slide-over Cart Drawer --}}
    <div id="cart-backdrop" class="hidden fixed inset-0 z-40 bg-stone-950/40 backdrop-blur-xs transition-opacity"></div>
    <aside id="cart-drawer" class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300">
        <div class="flex items-center justify-between border-b border-stone-200 px-6 py-4">
            <div>
                <h2 class="font-display text-lg font-bold text-stone-900">Your Order Bag</h2>
                <p class="text-xs text-stone-500">
                    <span id="drawer-item-count">{{ $summary['item_count'] }} {{ $summary['item_count'] === 1 ? 'item' : 'items' }}</span>
                    · <span id="drawer-slot-label">{{ $summary['slot_label'] }}</span>
                </p>
            </div>
            <button type="button" data-close-cart class="rounded-lg p-2 text-stone-400 hover:bg-stone-100 hover:text-stone-700 cursor-pointer" aria-label="Close bag">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div id="drawer-warnings" class="{{ empty($summary['stock_warnings']) ? 'hidden' : '' }} border-b border-rose-200 bg-rose-50 px-6 py-2.5 text-xs font-medium text-rose-800">
            @foreach($summary['stock_warnings'] as $warning)
                <p>⚠ {{ $warning }}</p>
            @endforeach
        </div>

        <div id="drawer-items" class="flex-1 overflow-y-auto px-6">
            @if(empty($summary['items']))
                <div class="flex flex-col items-center justify-center py-16 text-center">
                    <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-orange-50 text-2xl">🍽️</div>
                    <p class="font-semibold text-stone-900">Your bag is empty</p>
                    <p class="mt-1 text-sm text-stone-500">Add a chef-crafted dish from the menu to begin.</p>
                </div>
            @else
                @foreach($summary['items'] as $item)
                    <div class="flex gap-3.5 border-b border-stone-100 py-4">
                        <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" onerror="this.onerror=null;this.src='/images/fallback-food.svg';" class="h-16 w-16 shrink-0 rounded-xl object-cover bg-orange-50" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('dishes.show', $item['slug']) }}" class="truncate text-sm font-semibold text-stone-900 hover:text-orange-600">{{ $item['name'] }}</a>
                                <span class="text-sm font-semibold text-stone-900">{{ \App\Models\Order::formatMoney($item['line_total_cents']) }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-stone-500">
                                {{ \App\Models\Order::formatMoney($item['unit_price_cents']) }} each
                                @if(!empty($item['exceeds_stock']))
                                    <span class="ml-1 font-semibold text-rose-600">· Only {{ $item['remaining_quantity'] }} left</span>
                                @endif
                            </p>
                            @if($item['notes'])
                                <p class="mt-1 truncate text-xs text-orange-700">Note: {{ $item['notes'] }}</p>
                            @endif
                            <div class="mt-2.5 flex items-center justify-between">
                                <div class="inline-flex items-center rounded-lg border border-stone-200 bg-stone-50">
                                    <button type="button" data-drawer-qty data-dish-id="{{ $item['dish_id'] }}" data-qty="{{ $item['quantity'] - 1 }}" class="px-2.5 py-1 text-xs font-bold text-stone-700 hover:text-orange-600 cursor-pointer">−</button>
                                    <span class="px-2 text-xs font-semibold text-stone-900">{{ $item['quantity'] }}</span>
                                    <button type="button" data-drawer-qty data-dish-id="{{ $item['dish_id'] }}" data-qty="{{ $item['quantity'] + 1 }}" class="px-2.5 py-1 text-xs font-bold text-stone-700 hover:text-orange-600 cursor-pointer">+</button>
                                </div>
                                <form method="POST" action="{{ route('cart.remove', $item['dish_id']) }}" data-ajax-cart-remove data-dish-id="{{ $item['dish_id'] }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-stone-400 hover:text-rose-600 cursor-pointer">Remove</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        <div id="drawer-footer" class="{{ empty($summary['items']) ? 'hidden' : '' }} border-t border-stone-200 bg-stone-50 px-6 py-5">
            <div class="flex items-center justify-between text-sm">
                <span class="text-stone-600">Subtotal</span>
                <span id="drawer-subtotal" class="text-base font-bold text-stone-900">{{ \App\Models\Order::formatMoney($summary['subtotal_cents']) }}</span>
            </div>
            <p class="mt-1 text-xs text-stone-500">Taxes ({{ $summary['tax_rate_percent'] }}%), promo codes &amp; delivery calculated at checkout.</p>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <a href="{{ route('cart.index') }}" class="flex items-center justify-center rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm font-semibold text-stone-800 hover:bg-stone-100">
                    View Bag
                </a>
                <a href="{{ route('checkout.index') }}" class="flex items-center justify-center rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700">
                    Checkout
                </a>
            </div>
        </div>
    </aside>

    {{-- Toast Container --}}
    <div id="toast-container" class="pointer-events-none fixed bottom-5 right-5 z-50 flex flex-col gap-2"></div>
</body>
</html>
