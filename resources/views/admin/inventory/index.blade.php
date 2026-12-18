@extends('layouts.app')

@section('title', 'Hourly Inventory — Kitchen Admin')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.nav', ['heading' => 'Hour-Wise Inventory'])

        {{-- Summary KPIs --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Planned Portions ({{ $date }})</p>
                <p class="mt-1 font-display text-2xl font-bold text-stone-900">{{ $stats['total_initial'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Sold / Reserved</p>
                <p class="mt-1 font-display text-2xl font-bold text-orange-600">{{ $stats['total_sold'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Remaining Available</p>
                <p class="mt-1 font-display text-2xl font-bold text-emerald-700">{{ $stats['total_remaining'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Low / Sold Out Slots</p>
                <p class="mt-1 font-display text-2xl font-bold text-rose-600">{{ $stats['low_count'] }} / {{ $stats['sold_out_count'] }}</p>
            </div>
        </div>

        {{-- Date Filter & Bulk Actions --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-stone-200 bg-white p-4 shadow-2xs">
            <form method="GET" action="{{ route('admin.inventory.index') }}" class="flex flex-wrap items-center gap-3">
                <div>
                    <label for="inv-date" class="sr-only">Date</label>
                    <input id="inv-date" type="date" name="date" value="{{ $date }}" class="rounded-xl border border-stone-300 px-3 py-2 text-xs font-semibold text-stone-900" />
                </div>
                <div>
                    <label for="inv-cat" class="sr-only">Category</label>
                    <select id="inv-cat" name="category_id" class="rounded-xl border border-stone-300 px-3 py-2 text-xs font-semibold text-stone-900">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->icon }} {{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-xs font-semibold text-white hover:bg-orange-600 cursor-pointer">
                    Load Date
                </button>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.inventory.generate') }}" class="inline">
                    @csrf
                    <input type="hidden" name="date" value="{{ $date }}" />
                    <button type="submit" class="rounded-xl border border-orange-300 bg-orange-50 px-3.5 py-2 text-xs font-semibold text-orange-800 hover:bg-orange-100 cursor-pointer">
                        Auto-Fill Missing Slots
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.inventory.copy') }}" class="inline">
                    @csrf
                    <input type="hidden" name="source_date" value="{{ \Carbon\Carbon::parse($date)->subDay()->toDateString() }}" />
                    <input type="hidden" name="target_date" value="{{ $date }}" />
                    <button type="submit" class="rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-100 cursor-pointer">
                        Copy Previous Day
                    </button>
                </form>
            </div>
        </div>

        {{-- Dish x Hour Matrix --}}
        <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-2xs">
            <table class="w-full border-collapse text-left text-xs">
                <thead class="bg-stone-50 text-[11px] font-bold uppercase text-stone-600 border-b border-stone-200">
                    <tr>
                        <th class="sticky left-0 z-10 bg-stone-50 px-4 py-3 min-w-[210px] border-r border-stone-200">Dish</th>
                        @foreach($hours as $h)
                            <th class="px-2 py-3 text-center min-w-[92px] {{ $currentHour === $h ? 'bg-orange-100 text-orange-900' : '' }}">
                                {{ \App\Models\DishHourlyInventory::formatHourShort($h) }}
                                @if($currentHour === $h)
                                    <span class="block text-[9px] font-bold text-orange-700">NOW</span>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($dishes as $dish)
                        <tr class="hover:bg-stone-50/40">
                            <td class="sticky left-0 z-10 bg-white px-4 py-3 border-r border-stone-200">
                                <p class="font-bold text-stone-900 truncate max-w-[190px]">{{ $dish->name }}</p>
                                <p class="text-[11px] text-stone-500">{{ $dish->category?->icon }} {{ $dish->category?->name }}</p>
                            </td>
                            @foreach($hours as $h)
                                @php
                                    $slot = $matrix[$dish->id][$h] ?? null;
                                    $status = $slot?->stock_status ?? 'sold_out';
                                    $cellColor = match ($status) {
                                        'available' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                                        'low' => 'bg-amber-50 border-amber-300 text-amber-900',
                                        'paused' => 'bg-stone-100 border-stone-300 text-stone-500',
                                        default => 'bg-rose-50 border-rose-300 text-rose-900',
                                    };
                                @endphp
                                <td class="p-1.5 align-top {{ $currentHour === $h ? 'bg-orange-50/40' : '' }}">
                                    <div
                                        data-inv-cell
                                        data-dish-id="{{ $dish->id }}"
                                        data-date="{{ $date }}"
                                        data-hour="{{ $h }}"
                                        class="rounded-xl border p-2 text-center transition {{ $cellColor }}"
                                    >
                                        <p class="font-bold leading-none">
                                            <span data-cell-remaining>{{ $slot?->remaining_quantity ?? 0 }}</span>
                                            <span class="opacity-60">/</span>
                                            <span data-cell-initial class="opacity-75">{{ $slot?->initial_quantity ?? 0 }}</span>
                                        </p>
                                        <div class="mt-1.5 flex items-center justify-center gap-1">
                                            <button type="button" data-inv-delta="-5" class="rounded bg-white/80 px-1 py-0.5 text-[10px] font-bold hover:bg-white cursor-pointer">−5</button>
                                            <button type="button" data-inv-delta="5" class="rounded bg-white/80 px-1 py-0.5 text-[10px] font-bold hover:bg-white cursor-pointer">+5</button>
                                        </div>
                                        <button
                                            type="button"
                                            data-inv-toggle
                                            data-next-active="{{ ($slot?->is_active ?? false) ? '0' : '1' }}"
                                            class="mt-1 text-[9px] font-semibold underline opacity-75 hover:opacity-100 cursor-pointer"
                                        >
                                            {{ ($slot?->is_active ?? false) ? 'Pause' : 'Resume' }}
                                        </button>
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-stone-500">
            Cell format: <strong>remaining / planned</strong>. Use <strong>−5 / +5</strong> or <strong>Pause/Resume</strong> to adjust stock live (changes save instantly and sync to the storefront).
        </p>
    </div>
@endsection
