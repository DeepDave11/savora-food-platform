<div class="mb-8 flex flex-wrap items-center justify-between gap-4 border-b border-stone-200 pb-5">
    <div>
        <span class="text-xs font-semibold uppercase tracking-wider text-orange-600">Kitchen Operations</span>
        <h1 class="font-display text-3xl font-bold text-stone-900">{{ $heading }}</h1>
    </div>

    <nav class="flex flex-wrap items-center gap-2 text-xs font-semibold">
        <a href="{{ route('admin.dashboard') }}" class="rounded-xl px-3.5 py-2 {{ request()->routeIs('admin.dashboard') ? 'bg-stone-900 text-white' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-100' }}">
            Overview
        </a>
        <a href="{{ route('admin.inventory.index') }}" class="rounded-xl px-3.5 py-2 {{ request()->routeIs('admin.inventory.*') ? 'bg-stone-900 text-white' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-100' }}">
            Hourly Inventory
        </a>
        <a href="{{ route('admin.orders.index') }}" class="rounded-xl px-3.5 py-2 {{ request()->routeIs('admin.orders.*') ? 'bg-stone-900 text-white' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-100' }}">
            Orders
        </a>
        <a href="{{ route('admin.dishes.index') }}" class="rounded-xl px-3.5 py-2 {{ request()->routeIs('admin.dishes.*') ? 'bg-stone-900 text-white' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-100' }}">
            Dishes
        </a>
        <a href="{{ route('admin.categories.index') }}" class="rounded-xl px-3.5 py-2 {{ request()->routeIs('admin.categories.*') ? 'bg-stone-900 text-white' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-100' }}">
            Categories
        </a>
        <a href="{{ route('admin.promos.index') }}" class="rounded-xl px-3.5 py-2 {{ request()->routeIs('admin.promos.*') ? 'bg-stone-900 text-white' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-100' }}">
            Promos
        </a>
        <a href="{{ route('admin.settings.index') }}" class="rounded-xl px-3.5 py-2 {{ request()->routeIs('admin.settings.*') ? 'bg-stone-900 text-white' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-100' }}">
            Settings
        </a>
        <a href="{{ route('admin.dishes.create') }}" class="rounded-xl bg-orange-600 px-3.5 py-2 text-white hover:bg-orange-700">
            + New Dish
        </a>
    </nav>
</div>
