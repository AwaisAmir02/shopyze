@extends('layouts.client')

@section('title', 'Staff')

@section('content')
<div class="max-w-4xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">Staff</h1>
        <p class="text-sm text-muted">The people who can sign in to this admin, and what each of them may work on.</p>
    </div>

    <form action="{{ route('client.staff.store') }}" method="POST" class="bg-white border border-line rounded-2xl p-6 space-y-4">
        @csrf
        <h2 class="text-base font-bold text-ink">Invite someone</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach(['name' => ['Name', 'text'], 'email' => ['Email address', 'email']] as $field => [$label, $type])
                <div>
                    <label for="{{ $field }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>
                    <input type="{{ $type }}" name="{{ $field }}" id="{{ $field }}" required maxlength="{{ $field === 'name' ? 100 : 255 }}" value="{{ old($field) }}" autocomplete="off" class="mt-1 block w-full px-3.5 py-2 border border-field rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent-deep">
                    @error($field)<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        @include('client.staff.areas', ['id' => 'new', 'ticked' => old('name') !== null ? (array) old('areas', []) : array_keys(\App\Models\ClientUser::AREAS), 'error' => $errors->first('areas')])
        <button type="submit" class="px-5 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl">Send invitation</button>
    </form>

    <ul class="bg-white border border-line rounded-2xl divide-y divide-line">
        @foreach($people as $person)
            <li class="p-5 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-ink">{{ $person->name }}@if($person->is(auth('client')->user())) <span class="font-normal text-muted">(you)</span>@endif</p>
                    <p class="text-xs text-muted break-all">{{ $person->email }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($person->hasRole('Owner'))
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-accent-soft text-accent-text border border-accent-line">Owner</span>
                    @else
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-surface text-muted border border-line">{{ $person->invited_at ? 'Invited, not joined yet' : 'Staff' }}</span>
                        @if($person->invited_at)
                            <form action="{{ route('client.staff.resend', $person) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg">Send again</button>
                            </form>
                        @endif
                        <form action="{{ route('client.staff.destroy', $person) }}" method="POST" onsubmit="return confirm('Remove this person? They will be signed out and can no longer open the admin.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Remove {{ $person->name }}" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg">Remove</button>
                        </form>
                    @endif
                </div>
                @unless($person->isOwner())
                    @php
                        $bag = $errors->getBag("staff{$person->id}");
                        $ticked = $person->areas ?? array_keys(\App\Models\ClientUser::AREAS);
                    @endphp
                    <details class="w-full" @if($bag->any()) open @endif>
                        <summary class="cursor-pointer text-xs text-muted hover:text-ink"><span class="font-semibold text-ink">Can use:</span> {{ $person->areas === null ? 'everything staff can' : collect(\App\Models\ClientUser::AREAS)->only($ticked)->map(fn ($area) => $area[0])->join(', ') }} <span class="underline">Change</span></summary>
                        <form action="{{ route('client.staff.update', $person) }}" method="POST" class="mt-3 space-y-3">
                            @csrf
                            @method('PUT')
                            @include('client.staff.areas', ['id' => $person->id, 'ticked' => $ticked, 'error' => $bag->first('areas')])
                            <button type="submit" class="px-4 py-1.5 bg-ink hover:bg-ink-soft text-white text-xs font-bold rounded-lg">Save</button>
                        </form>
                    </details>
                @endunless
                @if($person->invited_at && ! $person->hasRole('Owner'))
                    <div class="w-full">
                        <label for="link-{{ $person->id }}" class="block text-xs text-muted">Email not arrived? Send this link to them yourself. It works once, until {{ $person->invited_at->addDays(\App\Models\ClientUser::INVITE_DAYS)->format('M d, Y') }}.</label>
                        <input id="link-{{ $person->id }}" type="text" readonly value="{{ $person->invitationUrl() }}" onfocus="this.select()" class="mt-1 block w-full px-3 py-1.5 border border-line rounded-lg bg-surface text-xs text-muted font-mono">
                    </div>
                @endif
            </li>
        @endforeach
    </ul>

    <div class="bg-white border border-line rounded-2xl p-6 text-sm text-ink">
        <h2 class="font-bold">Only the owner can</h2>
        <p class="mt-2 text-muted">Change the store's look, pages, menus, plugins and currency, delete products and categories, and manage staff. Nobody on the staff can, whatever is ticked.</p>
    </div>
</div>
@endsection
