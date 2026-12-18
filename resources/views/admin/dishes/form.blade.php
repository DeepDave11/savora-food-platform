@extends('layouts.app')

@section('title', ($dish->exists ? 'Edit ' . $dish->name : 'New Dish') . ' — Savora Admin')

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        @include('admin.partials.nav', ['heading' => $dish->exists ? 'Edit Dish' : 'Add New Dish'])

        <form
            method="POST"
            action="{{ $dish->exists ? route('admin.dishes.update', $dish) : route('admin.dishes.store') }}"
            class="space-y-5 rounded-3xl border border-stone-200 bg-white p-6 sm:p-8 shadow-2xs"
        >
            @csrf
            @if($dish->exists)
                @method('PUT')
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-xs font-semibold text-stone-700">Dish Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $dish->name) }}" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="category_id" class="block text-xs font-semibold text-stone-700">Category</label>
                    <select id="category_id" name="category_id" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $dish->category_id) == $category->id)>
                                {{ $category->icon }} {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="subtitle" class="block text-xs font-semibold text-stone-700">Short Subtitle</label>
                <input id="subtitle" type="text" name="subtitle" value="{{ old('subtitle', $dish->subtitle) }}" placeholder="Key ingredients or flavor profile…" class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold text-stone-700">Full Description</label>
                <textarea id="description" name="description" rows="3" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">{{ old('description', $dish->description) }}</textarea>
                @error('description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <div>
                    <label for="price" class="block text-xs font-semibold text-stone-700">Price ($)</label>
                    <input id="price" type="number" step="0.01" min="0.50" name="price" value="{{ old('price', $dish->price_cents ? number_format($dish->price_cents / 100, 2, '.', '') : '') }}" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                    @error('price') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="compare_at_price" class="block text-xs font-semibold text-stone-700">Compare At ($)</label>
                    <input id="compare_at_price" type="number" step="0.01" min="0.50" name="compare_at_price" value="{{ old('compare_at_price', $dish->compare_at_cents ? number_format($dish->compare_at_cents / 100, 2, '.', '') : '') }}" class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                </div>
                <div>
                    <label for="prep_time_minutes" class="block text-xs font-semibold text-stone-700">Prep Time (min)</label>
                    <input id="prep_time_minutes" type="number" min="1" name="prep_time_minutes" value="{{ old('prep_time_minutes', $dish->prep_time_minutes) }}" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                </div>
                <div>
                    <label for="calories" class="block text-xs font-semibold text-stone-700">Calories</label>
                    <input id="calories" type="number" min="0" name="calories" value="{{ old('calories', $dish->calories) }}" class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                </div>
            </div>

            <div>
                <label for="image_url" class="block text-xs font-semibold text-stone-700">Photo URL</label>
                <input id="image_url" type="url" name="image_url" value="{{ old('image_url', $dish->image_url) }}" required placeholder="https://images.unsplash.com/..." class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                @error('image_url') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <span class="block text-xs font-semibold text-stone-700">Dietary Tags</span>
                @php $selectedTags = old('dietary_tags', $dish->dietary_tags ?? []); @endphp
                <div class="mt-2 flex flex-wrap gap-3">
                    @foreach($dietaryOptions as $tag)
                        <label class="inline-flex items-center gap-2 rounded-lg border border-stone-200 px-3 py-1.5 text-xs font-medium text-stone-700">
                            <input type="checkbox" name="dietary_tags[]" value="{{ $tag }}" @checked(in_array($tag, $selectedTags, true)) class="accent-orange-600" />
                            {{ $tag }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap gap-6 pt-2">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-stone-800">
                    <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $dish->is_available)) class="accent-orange-600" />
                    Available for ordering
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-medium text-stone-800">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $dish->is_featured)) class="accent-orange-600" />
                    Feature in hero spotlight
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-stone-100 pt-5">
                <a href="{{ route('admin.dishes.index') }}" class="rounded-xl border border-stone-300 px-5 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-100">Cancel</a>
                <button type="submit" class="rounded-xl bg-orange-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 cursor-pointer">
                    {{ $dish->exists ? 'Save Changes' : 'Create Dish' }}
                </button>
            </div>
        </form>
    </div>
@endsection
