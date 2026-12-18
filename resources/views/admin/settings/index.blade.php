@extends('layouts.app')

@section('title', 'Store Settings — Kitchen Admin')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.nav', ['heading' => 'Store Settings'])

        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6 rounded-3xl border border-stone-200 bg-white p-6 sm:p-8 shadow-2xs">
            @csrf
            @method('PUT')

            <section class="space-y-4">
                <h2 class="font-display text-xl font-bold text-stone-900 border-b border-stone-100 pb-2">Branding &amp; Messaging</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Store Name</label>
                        <input type="text" name="store_name" value="{{ old('store_name', $settings['store_name'] ?? 'Savora') }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Subtitle</label>
                        <input type="text" name="store_subtitle" value="{{ old('store_subtitle', $settings['store_subtitle'] ?? '') }}" class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700">Tagline / Footer Description</label>
                    <textarea name="tagline" rows="2" class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm">{{ old('tagline', $settings['tagline'] ?? '') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700">Kitchen Pickup Address</label>
                    <input type="text" name="kitchen_address" value="{{ old('kitchen_address', $settings['kitchen_address'] ?? '') }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Hero Badge (When Open)</label>
                        <input type="text" name="hero_badge_open" value="{{ old('hero_badge_open', $settings['hero_badge_open'] ?? '') }}" class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Hero Badge (After Hours)</label>
                        <input type="text" name="hero_badge_closed" value="{{ old('hero_badge_closed', $settings['hero_badge_closed'] ?? '') }}" class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                </div>
                <div class="rounded-xl bg-stone-50 p-4 border border-stone-200 space-y-2">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-stone-800">
                        <input type="checkbox" name="announcement_enabled" value="1" @checked(old('announcement_enabled', $settings['announcement_enabled'] ?? true)) class="accent-orange-600" />
                        Show top announcement bar
                    </label>
                    <input type="text" name="announcement_text" value="{{ old('announcement_text', $settings['announcement_text'] ?? '') }}" placeholder="Fresh hourly kitchen batches…" class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm" />
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="font-display text-xl font-bold text-stone-900 border-b border-stone-100 pb-2">Pricing &amp; Taxes</h2>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Delivery Fee ($)</label>
                        <input type="number" step="0.01" min="0" name="delivery_fee" value="{{ old('delivery_fee', number_format(((int) ($settings['delivery_fee_cents'] ?? 399)) / 100, 2, '.', '')) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Free Delivery Over ($)</label>
                        <input type="number" step="0.01" min="0" name="free_delivery_threshold" value="{{ old('free_delivery_threshold', number_format(((int) ($settings['free_delivery_threshold_cents'] ?? 3500)) / 100, 2, '.', '')) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Tax Rate (%)</label>
                        <input type="number" min="0" max="40" name="tax_rate_percent" value="{{ old('tax_rate_percent', $settings['tax_rate_percent'] ?? 8) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="font-display text-xl font-bold text-stone-900 border-b border-stone-100 pb-2">Kitchen Hours &amp; Live Sync</h2>
                <div class="grid gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Open Hour (0–22)</label>
                        <input type="number" min="0" max="22" name="open_hour" value="{{ old('open_hour', $settings['open_hour'] ?? 10) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Close Hour (1–23)</label>
                        <input type="number" min="1" max="23" name="close_hour" value="{{ old('close_hour', $settings['close_hour'] ?? 22) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Low Stock Alert ≤</label>
                        <input type="number" min="1" max="50" name="low_stock_default" value="{{ old('low_stock_default', $settings['low_stock_default'] ?? 3) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Poll Interval (sec)</label>
                        <input type="number" min="5" max="300" name="auto_poll_seconds" value="{{ old('auto_poll_seconds', $settings['auto_poll_seconds'] ?? 20) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm" />
                    </div>
                </div>
            </section>

            <div class="flex justify-end border-t border-stone-100 pt-5">
                <button type="submit" class="rounded-xl bg-orange-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 cursor-pointer">
                    Save &amp; Apply Settings
                </button>
            </div>
        </form>
    </div>
@endsection
