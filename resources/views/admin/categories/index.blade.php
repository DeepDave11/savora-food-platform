@extends('layouts.app')

@section('title', 'Categories — Kitchen Admin')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.nav', ['heading' => 'Menu Categories'])

        {{-- Add Category Form --}}
        <form method="POST" action="{{ route('admin.categories.store') }}" class="mb-8 rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
            @csrf
            <h2 class="font-display text-lg font-bold text-stone-900 mb-4">Add Category</h2>
            <div class="grid gap-3 sm:grid-cols-12 items-end">
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-stone-600">Name</label>
                    <input type="text" name="name" required placeholder="Wood-Fired Pizza" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" />
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-stone-600">Icon</label>
                    <input type="text" name="icon" placeholder="🍽️" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm text-center" />
                </div>
                <div class="sm:col-span-4">
                    <label class="block text-xs font-semibold text-stone-600">Description</label>
                    <input type="text" name="description" placeholder="Short description…" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" />
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-stone-600">Order</label>
                    <input type="number" name="sort_order" value="{{ $categories->count() + 1 }}" min="0" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" />
                </div>
                <div class="sm:col-span-3 flex items-center gap-3">
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-700">
                        <input type="checkbox" name="is_active" value="1" checked class="accent-orange-600" />
                        Active
                    </label>
                    <button type="submit" class="ml-auto rounded-xl bg-orange-600 px-4 py-2 text-xs font-semibold text-white hover:bg-orange-700 cursor-pointer">
                        + Add
                    </button>
                </div>
            </div>
        </form>

        {{-- Existing Categories --}}
        <div class="space-y-3">
            @foreach($categories as $category)
                <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-2xs">
                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="grid gap-3 sm:grid-cols-12 items-center">
                        @csrf
                        @method('PUT')
                        <div class="sm:col-span-1">
                            <input type="text" name="icon" value="{{ $category->icon }}" class="w-full rounded-lg border border-stone-200 px-2 py-1.5 text-center text-base" />
                        </div>
                        <div class="sm:col-span-3">
                            <input type="text" name="name" value="{{ $category->name }}" required class="w-full rounded-lg border border-stone-200 px-3 py-1.5 text-sm font-semibold text-stone-900" />
                            <p class="mt-0.5 text-[11px] text-stone-400">{{ $category->dishes_count }} dishes · /?category={{ $category->slug }}</p>
                        </div>
                        <div class="sm:col-span-4">
                            <input type="text" name="description" value="{{ $category->description }}" placeholder="Description…" class="w-full rounded-lg border border-stone-200 px-3 py-1.5 text-xs text-stone-600" />
                        </div>
                        <div class="sm:col-span-1">
                            <input type="number" name="sort_order" value="{{ $category->sort_order }}" min="0" class="w-full rounded-lg border border-stone-200 px-2 py-1.5 text-xs text-center" />
                        </div>
                        <div class="sm:col-span-3 flex items-center justify-end gap-2">
                            <label class="inline-flex items-center gap-1 text-[11px] font-medium text-stone-600">
                                <input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="accent-orange-600" />
                                Active
                            </label>
                            <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-orange-600 cursor-pointer">Save</button>
                            <button type="submit" form="del-cat-{{ $category->id }}" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                        </div>
                    </form>
                    <form id="del-cat-{{ $category->id }}" method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete category {{ $category->name }}?')">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endsection
