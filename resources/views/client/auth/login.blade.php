<!DOCTYPE html>
<html lang="en" class="h-full bg-surface">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Login - {{ app('tenant')->name }}</title>
    @vite(['resources/css/portal.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="flex justify-center">
            <span class="p-3 bg-accent rounded-2xl text-ink shadow-xl shadow-none">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            </span>
        </div>
        <h2 class="mt-6 text-center text-3xl font-extrabold text-ink">
            {{ app('tenant')->name }}
        </h2>
        <p class="mt-2 text-center text-sm text-muted font-medium">
            Store Owner & Staff Dashboard
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-4 border border-line rounded-2xl sm:px-10">
            <form class="space-y-6" action="{{ route('client.login.submit') }}" method="POST">
                @csrf
                
                @if ($errors->any())
                    <div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(session('success'))
                    <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg">
                        {{ session('success') }}
                    </div>
                @endif

                <div>
                    <label for="email" class="block text-sm font-semibold text-ink">
                        Email Address
                    </label>
                    <div class="mt-1">
                        <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email') }}"
                            class="appearance-none block w-full px-3 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-accent-deep focus:border-accent-deep sm:text-sm">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-ink">
                        Password
                    </label>
                    <div class="mt-1">
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                            class="appearance-none block w-full px-3 py-2 border border-field rounded-lg shadow-sm placeholder-muted focus:outline-none focus:ring-accent-deep focus:border-accent-deep sm:text-sm">
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember_me" name="remember" type="checkbox"
                            class="h-4 w-4 text-accent-text focus:ring-accent-deep border-field rounded">
                        <label for="remember_me" class="ml-2 block text-sm text-ink font-medium">
                            Remember me
                        </label>
                    </div>
                    <a href="{{ route('client.password.request') }}" class="text-sm font-semibold text-accent-text hover:text-ink">Forgot your password?</a>
                </div>

                <div>
                    <button type="submit"
                        class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-xl text-sm font-bold text-ink bg-accent hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-deep transition-colors">
                        Sign In
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
