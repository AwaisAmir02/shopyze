<!DOCTYPE html>
<html lang="en" class="h-full bg-surface">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <title>Invitation - {{ app('tenant')->name }}</title>
    @vite(['resources/css/portal.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col justify-center py-12 px-4 sm:px-6">
    <main class="mx-auto w-full max-w-md">
        <h1 class="text-center text-3xl font-extrabold text-ink">{{ app('tenant')->name }}</h1>
        @if($user)
            <p class="mt-2 text-center text-sm text-muted">Hi {{ $user->name }}, choose a password to open the store's admin.</p>
            <form action="{{ $action }}" method="POST" class="mt-8 bg-white p-6 sm:p-8 border border-line rounded-2xl space-y-5">
                @csrf
                @if ($errors->any())
                    <ul role="alert" class="p-3 bg-rose-50 border border-rose-200 text-rose-800 text-sm rounded-lg">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                @endif
                <div>
                    <label for="email" class="block text-sm font-semibold text-ink">Email address</label>
                    <input id="email" type="email" value="{{ $user->email }}" readonly autocomplete="username" class="mt-1 block w-full px-3 py-2 border border-line rounded-lg bg-surface text-sm text-muted">
                </div>
                <div>
                    <label for="password" class="block text-sm font-semibold text-ink">Password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" aria-describedby="password-help" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
                    <p id="password-help" class="text-xs text-muted mt-1">At least 8 characters.</p>
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-ink">Repeat the password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" class="mt-1 block w-full px-3 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
                </div>
                <button type="submit" class="w-full px-5 py-2.5 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Save and open the admin</button>
            </form>
        @else
            <div class="mt-8 bg-white p-6 sm:p-8 border border-line rounded-2xl text-center">
                <p class="text-sm text-ink">This invitation link no longer works. It may be too old, already used, or replaced by a newer one. Ask the store owner for a new invitation.</p>
                <a href="{{ route('client.login') }}" class="mt-4 inline-block text-sm font-semibold text-accent-text hover:text-ink">I have a password: sign in</a>
            </div>
        @endif
    </main>
</body>
</html>
