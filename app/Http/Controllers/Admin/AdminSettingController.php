<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'settings' => StoreSetting::allCached(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:60'],
            'store_subtitle' => ['nullable', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:300'],
            'kitchen_address' => ['required', 'string', 'max:200'],
            'hero_badge_open' => ['nullable', 'string', 'max:160'],
            'hero_badge_closed' => ['nullable', 'string', 'max:160'],
            'announcement_enabled' => ['nullable', 'boolean'],
            'announcement_text' => ['nullable', 'string', 'max:240'],
            'open_hour' => ['required', 'integer', 'min:0', 'max:22'],
            'close_hour' => ['required', 'integer', 'min:1', 'max:23', 'gte:open_hour'],
            'low_stock_default' => ['required', 'integer', 'min:1', 'max:50'],
            'auto_poll_seconds' => ['required', 'integer', 'min:5', 'max:300'],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:100'],
            'free_delivery_threshold' => ['required', 'numeric', 'min:0', 'max:1000'],
            'tax_rate_percent' => ['required', 'integer', 'min:0', 'max:40'],
        ]);

        StoreSetting::setValue('store_name', $validated['store_name']);
        StoreSetting::setValue('store_subtitle', $validated['store_subtitle'] ?? '');
        StoreSetting::setValue('tagline', $validated['tagline'] ?? '');
        StoreSetting::setValue('kitchen_address', $validated['kitchen_address']);
        StoreSetting::setValue('hero_badge_open', $validated['hero_badge_open'] ?? '');
        StoreSetting::setValue('hero_badge_closed', $validated['hero_badge_closed'] ?? '');
        StoreSetting::setValue('announcement_enabled', $request->boolean('announcement_enabled'));
        StoreSetting::setValue('announcement_text', $validated['announcement_text'] ?? '');
        StoreSetting::setValue('open_hour', (int) $validated['open_hour']);
        StoreSetting::setValue('close_hour', (int) $validated['close_hour']);
        StoreSetting::setValue('low_stock_default', (int) $validated['low_stock_default']);
        StoreSetting::setValue('auto_poll_seconds', (int) $validated['auto_poll_seconds']);
        StoreSetting::setValue('delivery_fee_cents', (int) round(((float) $validated['delivery_fee']) * 100));
        StoreSetting::setValue('free_delivery_threshold_cents', (int) round(((float) $validated['free_delivery_threshold']) * 100));
        StoreSetting::setValue('tax_rate_percent', (int) $validated['tax_rate_percent']);

        return back()->with('success', 'Store settings saved and applied live across the website.');
    }
}
