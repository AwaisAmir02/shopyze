{{--
    Standalone "choose a new password" page shared by the super-admin and
    store-admin portals. Expects: $heading, $subheading, $accent
    ('indigo'|'violet'), $updateRoute, $loginRoute, $token, $email.
--}}
@php
    $violet = ($accent ?? 'indigo') === 'violet';
    $badge = $violet ? 'bg-violet-600 shadow-violet-100' : 'bg-indigo-600 shadow-indigo-100';
    $btn = $violet ? 'bg-violet-600 hover:bg-violet-700 focus:ring-violet-500' : 'bg-indigo-600 hover:bg-indigo-700 focus:ring-indigo-500';
    $field = $violet ? 'focus:ring-violet-500 focus:border-violet-500' : 'focus:ring-indigo-500 focus:border-indigo-500';
    $link = $violet ? 'text-violet-600 hover:text-violet-700' : 'text-indigo-600 hover:text-indigo-700';
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - {{ $heading }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="flex justify-center">
            <span class="p-3 {{ $badge }} rounded-2xl text-white shadow-xl">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </span>
        </div>
        <h2 class="mt-6 text-center text-3xl font-extrabold text-slate-900">{{ $heading }}</h2>
        <p class="mt-2 text-center text-sm text-slate-600 font-medium">{{ $subheading }}</p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-4 shadow-xl border border-slate-100 rounded-2xl sm:px-10">
            <form class="space-y-6" action="{{ route($updateRoute) }}" method="POST">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                @if ($errors->any())
                    <div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700">Email Address</label>
                    <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email', $email) }}"
                        class="mt-1 appearance-none block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none {{ $field }} sm:text-sm">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700">New Password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8"
                        class="mt-1 appearance-none block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none {{ $field }} sm:text-sm">
                    <p class="text-xs text-slate-400 mt-1">At least 8 characters.</p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">Confirm New Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8"
                        class="mt-1 appearance-none block w-full px-3 py-2 border border-slate-300 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none {{ $field }} sm:text-sm">
                </div>

                <button type="submit"
                    class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white {{ $btn }} focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors">
                    Reset Password
                </button>

                <p class="text-center text-sm">
                    <a href="{{ route($loginRoute) }}" class="font-semibold {{ $link }}">Back to sign in</a>
                </p>
            </form>
        </div>
    </div>
</body>
</html>
