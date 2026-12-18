@extends('layouts.app')

@section('title', 'Sign In — Savora Kitchen')

@section('content')
    <div class="mx-auto max-w-md px-4 py-14 sm:px-6">
        <div class="rounded-3xl border border-stone-200 bg-white p-8 shadow-2xs">
            <h1 class="font-display text-3xl font-bold text-stone-900">Welcome Back</h1>
            <p class="mt-1.5 text-sm text-stone-500">Sign in to view your orders or manage the kitchen.</p>

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-stone-700">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-orange-500 focus:outline-none"
                    />
                    @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-stone-700">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-orange-500 focus:outline-none"
                    />
                </div>

                <label class="flex items-center gap-2 text-xs text-stone-600">
                    <input type="checkbox" name="remember" class="accent-orange-600" />
                    Remember me on this device
                </label>

                <button type="submit" class="w-full rounded-xl bg-orange-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 cursor-pointer">
                    Sign In
                </button>
            </form>

            <div class="mt-6 rounded-2xl border border-stone-200 bg-stone-50 p-4 text-xs">
                <p class="font-semibold text-stone-800">Demo Accounts (password: <span class="font-mono">password</span>)</p>
                <div class="mt-2.5 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        onclick="document.getElementById('email').value='customer@savora.test';document.getElementById('password').value='password';"
                        class="rounded-lg border border-stone-300 bg-white px-2.5 py-2 font-semibold text-stone-700 hover:bg-stone-100 cursor-pointer"
                    >
                        Fill Customer
                    </button>
                    <button
                        type="button"
                        onclick="document.getElementById('email').value='admin@savora.test';document.getElementById('password').value='password';"
                        class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-2 font-semibold text-amber-900 hover:bg-amber-100 cursor-pointer"
                    >
                        Fill Admin
                    </button>
                </div>
            </div>

            <p class="mt-6 text-center text-xs text-stone-500">
                New to Savora?
                <a href="{{ route('register') }}" class="font-semibold text-orange-600 hover:underline">Create an account</a>
            </p>
        </div>
    </div>
@endsection
