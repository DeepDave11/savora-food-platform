<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminPromoController extends Controller
{
    public function index(): View
    {
        $promos = PromoCode::orderByDesc('is_active')->orderBy('code')->get();

        return view('admin.promos.index', compact('promos'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:promo_codes,code'],
            'description' => ['required', 'string', 'max:180'],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'min:1', 'max:500'],
            'min_order' => ['required', 'numeric', 'min:0', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $discountValue = $validated['discount_type'] === 'percent'
            ? min(100, (int) round((float) $validated['discount_value']))
            : (int) round(((float) $validated['discount_value']) * 100);

        PromoCode::create([
            'code' => strtoupper($validated['code']),
            'description' => $validated['description'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => $discountValue,
            'min_order_cents' => (int) round(((float) $validated['min_order']) * 100),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Promo code '.strtoupper($validated['code']).' created.');
    }

    public function toggle(PromoCode $promo): RedirectResponse
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('success', "Promo {$promo->code} is now ".($promo->is_active ? 'active' : 'disabled').'.');
    }

    public function destroy(PromoCode $promo): RedirectResponse
    {
        $code = $promo->code;
        $promo->delete();

        return back()->with('success', "Promo {$code} deleted.");
    }
}
