@extends('layouts.storefront')

@section('title', __('Forgot Password'))

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-100 rounded-3xl p-8 shadow-xl shadow-slate-100/50 space-y-6">
    <div class="text-center space-y-2">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Forgot Your Password?') }}</h1>
        <p class="text-sm text-slate-500 font-medium">{{ __('Enter your email and we\'ll send you a link to set a new password. This also works if you\'ve only checked out as a guest before.') }}</p>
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

    @if (session('status'))
        <div class="p-4 bg-emerald-50 border-s-4 border-emerald-500 text-emerald-800 text-xs rounded-e-md">
            {{ session('status') }}
        </div>
    @endif

    <form action="{{ route('storefront.password.email') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700">{{ __('Email Address') }}</label>
            <input type="email" name="email" id="email" required autocomplete="email" value="{{ old('email') }}" placeholder="buyer@domain.com"
                class="mt-1 block w-full px-3.5 py-2 border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent focus:outline-none">
        </div>

        <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg shadow-sm transition-colors text-sm">
            {{ __('Email Reset Link') }}
        </button>
    </form>

    <p class="text-center text-xs font-semibold text-slate-500">
        <a href="{{ route('storefront.login') }}" class="text-indigo-600 hover:text-indigo-700">{{ __('Back to sign in') }}</a>
    </p>
</div>
@endsection
