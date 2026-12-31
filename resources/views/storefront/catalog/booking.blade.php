{{-- Booking the service $product: who, which day, what time, and who is coming. --}}
@php
    $totals = \App\Services\Bookings\Booker::totals($product);
    $customer = auth('customer')->user();
    $input = 'mt-1 w-full px-3.5 py-2 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500';
@endphp
@if($product->staff->isEmpty())
    <p class="pt-6 border-t border-slate-100 text-sm text-slate-500">{{ __('This service can\'t be booked online at the moment.') }}</p>
@else
<form action="{{ route('storefront.booking.store', $product->slug) }}" method="POST" id="booking" data-booking data-slots="{{ \App\Support\StoreLanguage::prefix() . route('storefront.booking.slots', $product->slug, false) }}" class="scroll-mt-20 pt-6 border-t border-slate-100 space-y-5">
    @csrf
    <input type="hidden" name="start" value="{{ old('start') }}">
    @if($errors->any())
        <div class="p-4 bg-rose-50 border-s-4 border-rose-500 text-rose-800 text-xs rounded-e-md">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    @if($product->staff->count() > 1)
        <div>
            <label for="booking-staff" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">{{ __('With') }}</label>
            <select name="staff" id="booking-staff" class="{{ $input }}">
                <option value="">{{ __('Anyone who is free') }}</option>
                @foreach($product->staff as $person)<option value="{{ $person->id }}" @selected((int) old('staff') === $person->id)>{{ $person->name }}</option>@endforeach
            </select>
        </div>
    @else
        <p class="text-sm text-slate-600">{{ __('With') }} <strong>{{ $product->staff->first()->name }}</strong></p>
    @endif

    <div class="border border-slate-200 rounded-2xl p-4">
        <div class="flex items-center justify-between mb-3">
            <button type="button" disabled data-month="-1" aria-label="{{ __('Earlier month') }}" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30">←</button>
            <span data-month-name aria-live="polite" class="text-sm font-bold text-slate-900"></span>
            <button type="button" disabled data-month="1" aria-label="{{ __('Later month') }}" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30">→</button>
        </div>
        <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-slate-500" aria-hidden="true">
            @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)<span>{{ __($day) }}</span>@endforeach
        </div>
        <div data-days class="grid grid-cols-7 gap-1 mt-1"></div>
        <p data-booking-note role="status" class="text-xs text-slate-500 mt-3">{{ __('Loading the free times…') }}</p>
        <div data-times class="grid grid-cols-3 sm:grid-cols-4 gap-2 mt-3"></div>
        <p class="text-[11px] text-slate-500 mt-3">{{ __('Times are in :zone.', ['zone' => str_replace(' time', ' ' . __('time'), \App\Support\StoreTime::name())]) }}</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach([['name', 'Full Name', 'text', 255, $customer?->name], ['phone', 'Phone Number', 'tel', 50, $customer?->contactPhone()], ['email', 'Email Address', 'email', 255, $customer?->email]] as [$field, $label, $kind, $max, $known])
            <div class="{{ $field === 'email' ? 'sm:col-span-2' : '' }}">
                <label for="booking-{{ $field }}" class="block text-xs font-semibold text-slate-600">{{ __($label) }}</label>
                <input type="{{ $kind }}" name="{{ $field }}" id="booking-{{ $field }}" required maxlength="{{ $max }}" value="{{ old($field, $known) }}" class="{{ $input }}">
            </div>
        @endforeach
        <div class="sm:col-span-2">
            <label for="booking-note" class="block text-xs font-semibold text-slate-600">{{ __('Anything we should know? (optional)') }}</label>
            <textarea name="note" id="booking-note" rows="2" maxlength="500" class="{{ $input }}">{{ old('note') }}</textarea>
        </div>
    </div>

    <p class="text-sm text-slate-600">{{ __('To pay at your appointment:') }} <strong class="text-slate-950">@money($totals->total)</strong>{{ $totals->tax > 0 ? ' ' . __('with tax') : '' }}</p>
    <button type="submit" disabled class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-200 disabled:text-slate-500 text-white text-sm font-bold rounded-xl transition-all">{{ __('Choose a day and time') }}</button>
</form>
<script>
    (function() {
        var form = document.querySelector('[data-booking]');
        var find = function(name) { return form.querySelector('[data-' + name + ']'); };
        var note = find('booking-note'), daysEl = find('days'), timesEl = find('times'), submit = form.querySelector('[type="submit"]');
        var free = {}, month, day = null, request = 0, wanted = form.start.value;
        var pad = function(n) { return String(n).padStart(2, '0'); };
        var words = function(date, options) { return new Date(date + 'T00:00:00Z').toLocaleDateString(@js(['en' => 'en-US', 'ur' => 'ur-PK-u-nu-latn'][app()->getLocale()] ?? 'en-US'), Object.assign({ timeZone: 'UTC' }, options)); };

        function button(text, label, pressed, choose) {
            var el = document.createElement('button');
            el.type = 'button';
            el.textContent = text;
            el.setAttribute('aria-label', label);
            el.setAttribute('aria-pressed', pressed ? 'true' : 'false');
            el.className = 'py-2 text-sm rounded-lg font-semibold ' + (pressed ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100');
            el.addEventListener('click', choose);
            return el;
        }

        function chooseTime(slot) {
            form.start.value = slot ? slot[0] : '';
            submit.disabled = !slot;
            submit.textContent = slot ? @js(__('Book :day at :time')).replace(':day', words(day, { weekday: 'short', month: 'short', day: 'numeric' })).replace(':time', slot[1]) : @js(__('Choose a day and time'));
            timesEl.replaceChildren.apply(timesEl, (free[day] || []).map(function(one) {
                return button(one[1], one[1], slot === one, function() { chooseTime(one); });
            }));
        }

        function chooseDay(date) {
            day = date;
            show();
            chooseTime(null);
        }

        function show() {
            var months = Object.keys(free).map(function(d) { return d.slice(0, 7); });
            var y = Number(month.slice(0, 4)), m = Number(month.slice(5));
            find('month-name').textContent = words(month + '-01', { month: 'long', year: 'numeric' });
            form.querySelector('[data-month="-1"]').disabled = !months.some(function(one) { return one < month; });
            form.querySelector('[data-month="1"]').disabled = !months.some(function(one) { return one > month; });
            var cells = [], blanks = (new Date(Date.UTC(y, m - 1, 1)).getUTCDay() + 6) % 7, last = new Date(Date.UTC(y, m, 0)).getUTCDate();
            for (var i = 0; i < blanks; i++) cells.push(document.createElement('span'));
            for (var d = 1; d <= last; d++) {
                (function(date, d) {
                    if (free[date]) return cells.push(button(d, words(date, { weekday: 'long', month: 'long', day: 'numeric' }), date === day, function() { chooseDay(date); }));
                    var el = document.createElement('span');
                    el.className = 'py-2 text-sm text-slate-300 text-center';
                    el.textContent = d;
                    cells.push(el);
                })(month + '-' + pad(d), d);
            }
            daysEl.replaceChildren.apply(daysEl, cells);
        }

        function load() {
            var mine = ++request;
            fetch(form.dataset.slots + '?staff=' + (form.staff ? form.staff.value : ''), { headers: { 'Accept': 'application/json' } })
                .then(function(response) { return response.ok ? response.json() : Promise.reject(); })
                .then(function(answer) {
                    if (mine !== request) return;
                    free = answer.days;
                    var first = Object.keys(free)[0];
                    note.textContent = first ? @js(__('Days with free times are highlighted.')) : @js(__('There are no free times at the moment.'));
                    // The time from before a mistake in the form, if it is still free.
                    var again = null;
                    day = Object.keys(free).find(function(date) {
                        return again = free[date].find(function(slot) { return String(slot[0]) === wanted; });
                    }) || null;
                    wanted = null;
                    month = (day || first || new Date().toISOString()).slice(0, 7);
                    show();
                    chooseTime(again || null);
                })
                .catch(function() { if (mine === request) note.textContent = @js(__('The free times could not be loaded. Please reload the page.')); });
        }

        form.querySelectorAll('[data-month]').forEach(function(el) {
            el.addEventListener('click', function() {
                var next = new Date(Date.UTC(Number(month.slice(0, 4)), Number(month.slice(5)) - 1 + Number(el.dataset.month), 1));
                month = next.toISOString().slice(0, 7);
                show();
            });
        });
        if (form.staff) form.staff.addEventListener('change', load);
        // A double click is one appointment. Coming back with the Back button loads the times anew.
        form.addEventListener('submit', function() { setTimeout(function() { submit.disabled = true; }); });
        window.addEventListener('pageshow', load);
    })();
</script>
@endif
