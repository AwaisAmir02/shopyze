@extends('layouts.storefront')

@section('title', 'Create Account')

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-100 rounded-3xl p-8 shadow-xl shadow-slate-100/50 space-y-6">
    <div class="text-center space-y-2">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Create Your Account</h1>
        <p class="text-sm text-slate-500 font-medium">Track your orders, save your wishlist and check out faster.</p>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-xs rounded-r-md">
            <ul class="list-disc pl-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('storefront.register.submit') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-semibold text-slate-700">Full Name</label>
            <input type="text" name="name" id="name" required autocomplete="name" value="{{ old('name') }}" placeholder="Jane Doe"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent focus:outline-none">
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700">Email Address</label>
            <input type="email" name="email" id="email" required autocomplete="email" value="{{ old('email') }}" placeholder="buyer@domain.com"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700">Password</label>
            <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent focus:outline-none">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">Confirm Password</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent focus:outline-none">
        </div>

        <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg shadow-sm transition-colors text-sm">
            Create Account
        </button>
    </form>

    <p class="text-center text-xs font-semibold text-slate-500">
        Already have an account?
        <a href="{{ route('storefront.login') }}" class="text-indigo-600 hover:text-indigo-700">Sign in</a>
    </p>
</div>
@endsection
