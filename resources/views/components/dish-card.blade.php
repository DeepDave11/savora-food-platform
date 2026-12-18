@props(['dish', 'stock' => null])
@php
    $remaining = $stock ? (int) $stock['remaining_quantity'] : 0;
    $status = $stock['status'] ?? 'sold_out';
    $isSoldOut = $status === 'sold_out' || $status === 'paused';
    $isLow = $status === 'low';
    $badgeClass = match ($status) {
        'available' => 'bg-emerald-50/95 text-emerald-800 border-emerald-200',
        'low' => 'bg-amber-50/95 text-amber-900 border-amber-300',
        'paused' => 'bg-stone-200/95 text-stone-700 border-stone-300',
        default => 'bg-rose-50/95 text-rose-800 border-rose-200',
    };
    $badgeText = match ($status) {
        'available' => "{$remaining} left",
        'low' => "Only {$remaining} left!",
        'paused' => 'Paused this hour',
        default => 'Sold out this hour',
    };
@endphp

<article data-dish-card="{{ $dish->id }}" class="group flex flex-col overflow-hidden rounded-2xl border border-stone-200/90 bg-white shadow-xs transition duration-200 hover:-translate-y-0.5 hover:shadow-md {{ $isSoldOut ? 'opacity-85' : '' }}">
    <a href="{{ route('dishes.show', $dish->slug) }}" class="relative block aspect-[16/10] overflow-hidden bg-orange-50">
        <img
            src="{{ $dish->image_url }}"
            alt="{{ $dish->name }}"
            loading="lazy"
            onerror="this.onerror=null;this.src='/images/fallback-food.svg';"
            class="h-full w-full object-cover transition duration-500 group-hover:scale-105 {{ $isSoldOut ? 'grayscale-[40%]' : '' }}"
        />
        <div class="absolute inset-x-0 top-0 flex items-start justify-between p-3">
            @if($dish->is_featured)
                <span class="rounded-full bg-stone-900/85 px-2.5 py-1 text-[11px] font-semibold text-amber-300 backdrop-blur-xs">
                    ★ Chef's Pick
                </span>
            @else
                <span></span>
            @endif
            <span class="rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-semibold text-stone-700 shadow-xs">
                ⏱ {{ $dish->prep_time_minutes }} min
            </span>
        </div>
        <div class="absolute bottom-3 left-3">
            <span data-stock-badge="{{ $dish->id }}" class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[11px] font-bold shadow-xs backdrop-blur-xs {{ $badgeClass }}">
                <span class="h-1.5 w-1.5 rounded-full {{ $status === 'available' ? 'bg-emerald-500' : ($isLow ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
                <span>{{ $badgeText }}</span>
            </span>
        </div>
    </a>

    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-center justify-between gap-2 text-xs text-stone-500">
            <span class="font-medium text-orange-700">{{ $dish->category?->icon }} {{ $dish->category?->name }}</span>
            <span class="inline-flex items-center gap-1 font-medium text-stone-700">
                <span class="text-amber-500">★</span> {{ number_format($dish->rating, 1) }}
                <span class="text-stone-400">({{ $dish->reviews_count }})</span>
            </span>
        </div>

        <h3 class="mt-1.5 font-display text-lg font-bold leading-snug text-stone-900">
            <a href="{{ route('dishes.show', $dish->slug) }}" class="hover:text-orange-600 transition">
                {{ $dish->name }}
            </a>
        </h3>

        @if($dish->subtitle)
            <p class="mt-1 line-clamp-2 text-sm text-stone-500 leading-relaxed">{{ $dish->subtitle }}</p>
        @endif

        @if(!empty($dish->dietary_tags))
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach(array_slice($dish->dietary_tags, 0, 3) as $tag)
                    <span class="rounded-md bg-stone-100 px-2 py-0.5 text-[11px] font-medium text-stone-600">{{ $tag }}</span>
                @endforeach
            </div>
        @endif

        <div class="mt-auto flex items-center justify-between gap-3 pt-5">
            <div>
                <span class="text-lg font-bold text-stone-900">{{ $dish->formatted_price }}</span>
                @if($dish->formatted_compare_at)
                    <span class="ml-1.5 text-xs text-stone-400 line-through">{{ $dish->formatted_compare_at }}</span>
                @endif
            </div>

            <form method="POST" action="{{ route('cart.add', $dish) }}" data-ajax-add-cart>
                @csrf
                <input type="hidden" name="quantity" value="1" />
                <button
                    type="submit"
                    data-stock-button="{{ $dish->id }}"
                    @disabled($isSoldOut)
                    class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold shadow-xs transition {{ $isSoldOut ? 'bg-stone-200 text-stone-500 cursor-not-allowed' : 'bg-orange-600 text-white hover:bg-orange-700 cursor-pointer' }}"
                >
                    <span>{{ $isSoldOut ? 'Sold Out' : '+ Add to Bag' }}</span>
                </button>
            </form>
        </div>
    </div>
</article>
