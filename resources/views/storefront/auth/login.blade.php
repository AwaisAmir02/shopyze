@extends('layouts.storefront')

@section('title', __('Customer Sign In'))

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-100 rounded-3xl p-8 shadow-xl shadow-slate-100/50 space-y-6">
    <div class="text-center space-y-2">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Customer Sign In') }}</h1>
        <p class="text-sm text-slate-500 font-medium">{{ __('Access your order history, delivery details, and account info.') }}</p>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border-s-4 border-rose-500 text-rose-800 text-xs rounded-e-md">
            <ul class="list-disc ps-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="p-4 bg-emerald-50 border-s-4 border-emerald-500 text-emerald-800 text-xs rounded-e-md">
            {{ session('success') }}
        </div>
    @endif

    <form action="{{ route('storefront.login.submit') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700">{{ __('Email Address') }}</label>
            <input type="email" name="email" id="email" required value="{{ old('email') }}" placeholder="buyer@domain.com"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700">{{ __('Password') }}</label>
            <input type="password" name="password" id="password" required placeholder="••••••••"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent focus:outline-none">
        </div>

        <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>{{ __('Remember me') }}</span>
            </label>
            <a href="{{ route('storefront.password.request') }}" class="text-indigo-600 hover:text-indigo-700">{{ __('Forgot your password?') }}</a>
        </div>

        <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg shadow-sm transition-colors text-sm">
            {{ __('Sign In') }}
        </button>
    </form>

    <p class="text-center text-xs font-semibold text-slate-500">
        {{ __('New here?') }}
        <a href="{{ route('storefront.register') }}" class="text-indigo-600 hover:text-indigo-700">{{ __('Create an account') }}</a>
    </p>
</div>
@endsection
