@extends('layouts.app')

@section('title', 'Create Account — Savora Kitchen')

@section('content')
    <div class="mx-auto max-w-md px-4 py-12 sm:px-6">
        <div class="rounded-3xl border border-stone-200 bg-white p-8 shadow-2xs">
            <h1 class="font-display text-3xl font-bold text-stone-900">Join Savora</h1>
            <p class="mt-1.5 text-sm text-stone-500">Save your delivery address and track every order.</p>

            <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-semibold text-stone-700">Full Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-stone-700">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                    @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold text-stone-700">Phone (Optional)</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                </div>

                <div>
                    <label for="default_address" class="block text-xs font-semibold text-stone-700">Default Delivery Address (Optional)</label>
                    <input id="default_address" type="text" name="default_address" value="{{ old('default_address') }}" class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-stone-700">Password</label>
                    <input id="password" type="password" name="password" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-stone-700">Confirm Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none" />
                </div>

                <button type="submit" class="w-full rounded-xl bg-orange-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 cursor-pointer">
                    Create Account
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-stone-500">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-orange-600 hover:underline">Sign in</a>
            </p>
        </div>
    </div>
@endsection
