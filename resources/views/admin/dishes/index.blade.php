@extends('layouts.app')

@section('title', 'Manage Dishes — Savora Admin')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.nav', ['heading' => 'Menu Management'])

        <form method="GET" action="{{ route('admin.dishes.index') }}" class="mb-6 flex items-center gap-3">
            <select name="category_id" onchange="this.form.submit()" class="rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm font-medium text-stone-800">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->icon }} {{ $category->name }}</option>
                @endforeach
            </select>
        </form>

        <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50 text-xs font-semibold uppercase text-stone-500">
                        <tr>
                            <th class="px-6 py-3">Dish</th>
                            <th class="px-6 py-3">Category</th>
                            <th class="px-6 py-3">Price</th>
                            <th class="px-6 py-3">Prep</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($dishes as $dish)
                            <tr class="hover:bg-stone-50/70">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $dish->image_url }}" alt="{{ $dish->name }}" onerror="this.onerror=null;this.src='/images/fallback-food.svg';" class="h-12 w-12 rounded-xl object-cover bg-orange-50" />
                                        <div>
                                            <p class="font-semibold text-stone-900">{{ $dish->name }}</p>
                                            <p class="text-xs text-stone-500">{{ $dish->is_featured ? '★ Featured' : 'Standard menu' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-xs text-stone-700">{{ $dish->category?->icon }} {{ $dish->category?->name }}</td>
                                <td class="px-6 py-4 font-semibold text-stone-900">{{ $dish->formatted_price }}</td>
                                <td class="px-6 py-4 text-xs text-stone-600">{{ $dish->prep_time_minutes }} min</td>
                                <td class="px-6 py-4">
                                    <form method="POST" action="{{ route('admin.dishes.toggle', $dish) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-full border px-3 py-1 text-xs font-semibold cursor-pointer {{ $dish->is_available ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
                                            {{ $dish->is_available ? 'Available' : 'Sold Out' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.dishes.edit', $dish) }}" class="rounded-lg border border-stone-200 px-3 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-100">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.dishes.destroy', $dish) }}" onsubmit="return confirm('Delete {{ addslashes($dish->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">
            {{ $dishes->links() }}
        </div>
    </div>
@endsection
