@extends('layouts.app')

@section('title', 'Promo Codes — Kitchen Admin')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.nav', ['heading' => 'Promo Codes'])

        {{-- Add Promo Form --}}
        <form method="POST" action="{{ route('admin.promos.store') }}" class="mb-8 rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
            @csrf
            <h2 class="font-display text-lg font-bold text-stone-900 mb-4">Create Promo Code</h2>
            <div class="grid gap-3 sm:grid-cols-12 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-stone-600">Code</label>
                    <input type="text" name="code" required placeholder="DINNER10" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm uppercase font-mono" />
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-stone-600">Description</label>
                    <input type="text" name="description" required placeholder="10% off dinner orders" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-stone-600">Type</label>
                    <select name="discount_type" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        <option value="percent">Percent (%)</option>
                        <option value="fixed">Fixed ($)</option>
                    </select>
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-stone-600">Value</label>
                    <input type="number" step="0.01" min="1" name="discount_value" required placeholder="10" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-stone-600">Min Order ($)</label>
                    <input type="number" step="0.01" min="0" name="min_order" value="0" required class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" />
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="w-full rounded-xl bg-orange-600 px-4 py-2 text-xs font-semibold text-white hover:bg-orange-700 cursor-pointer">
                        + Create
                    </button>
                </div>
            </div>
        </form>

        {{-- List Promos --}}
        <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xs">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-xs font-semibold uppercase text-stone-500">
                    <tr>
                        <th class="px-6 py-3">Code</th>
                        <th class="px-6 py-3">Description</th>
                        <th class="px-6 py-3">Discount</th>
                        <th class="px-6 py-3">Min Order</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($promos as $promo)
                        <tr>
                            <td class="px-6 py-4 font-mono font-bold text-stone-900">{{ $promo->code }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ $promo->description }}</td>
                            <td class="px-6 py-4 font-semibold text-stone-900">
                                {{ $promo->discount_type === 'percent' ? $promo->discount_value.'%' : \App\Models\Order::formatMoney($promo->discount_value) }}
                            </td>
                            <td class="px-6 py-4 text-stone-600">{{ \App\Models\Order::formatMoney($promo->min_order_cents) }}</td>
                            <td class="px-6 py-4">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $promo->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600' }}">
                                    {{ $promo->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <form method="POST" action="{{ route('admin.promos.toggle', $promo) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-stone-300 px-3 py-1 text-xs font-semibold text-stone-700 hover:bg-stone-100 cursor-pointer">
                                        {{ $promo->is_active ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.promos.destroy', $promo) }}" class="inline" onsubmit="return confirm('Delete promo {{ $promo->code }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
