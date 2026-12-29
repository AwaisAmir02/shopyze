<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\GiftCard;
use App\Support\Csv;
use App\Support\Currency;
use App\Support\Search;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Gift cards that the store gives away: nobody pays for them. */
class GiftCardController extends Controller
{
    use ListsRecords;

    private const SORTS = ['issued' => 'created_at', 'left' => 'remaining_balance', 'expires' => 'expires_at'];
    private const COLUMNS = ['amount' => 'Amount', 'code' => 'Code', 'expires_at' => 'Expires', 'note' => 'Note'];
    private const MAX_ROWS = 1000;

    public function index(Request $request)
    {
        $search = $this->filterText($request, 'search');
        $cards = GiftCard::query()->when($search !== '', fn ($q) => $q->whereAny(['code', 'note'], 'like', Search::contains($search)));

        return view('client.gift-cards.index', [
            'cards' => $this->applySort($cards, $request, self::SORTS, '-issued')->paginate(20)->withQueryString(),
            'search' => $search,
            // What shoppers can still spend
            'open' => GiftCard::where('is_active', true)->where('currency_code', Currency::current())
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', today()))->sum('remaining_balance'),
        ]);
    }

    public function create()
    {
        return view('client.gift-cards.create');
    }

    public function store(Request $request)
    {
        $request->merge(['code' => GiftCard::cleanCode($request->string('code'))]);
        $data = $request->validate(self::rules() + ['count' => 'nullable|integer|min:1|max:100'], self::messages());
        $count = (int) ($data['count'] ?? 1);
        if ($count > 1 && $data['code']) {
            return back()->withInput()->withErrors(['code' => 'Leave the code empty to make several cards: each gets its own.']);
        }

        $cards = DB::transaction(fn () => collect(range(1, $count))->map(fn () => $this->issue($data)));
        ActivityLog::log('gift_card.issued', $count === 1 ? "Issued gift card {$cards[0]->ending()} of {$cards[0]->money($cards[0]->initial_balance)}"
            : "Issued {$count} gift cards of {$cards[0]->money($cards[0]->initial_balance)}", $count === 1 ? $cards[0] : null);

        return $count === 1
            ? redirect()->route('client.gift-cards.show', $cards[0])->with('success', 'Gift card made. Give its code to your customer.')
            : redirect()->route('client.gift-cards.index')->with('success', "{$count} gift cards made. Export the list to get their codes.");
    }

    public function show(GiftCard $card)
    {
        return view('client.gift-cards.show', ['card' => $card, 'orders' => $card->orders()->with('customer')->latest()->latest('id')->get()]);
    }

    /** On or off, until when, and the note. The credit itself only changes by orders. */
    public function update(Request $request, GiftCard $card)
    {
        $data = $request->validate(['is_active' => 'required|boolean', 'expires_at' => 'nullable|date_format:Y-m-d', 'note' => 'nullable|string|max:255']);
        $card->fill($data)->save();
        if ($card->wasChanged('is_active')) {
            ActivityLog::log('gift_card.changed', "Gift card {$card->ending()} turned " . ($card->is_active ? 'on' : 'off'), $card);
        }

        return back()->with('success', 'Gift card saved.');
    }

    public function export()
    {
        $rows = function () {
            foreach (GiftCard::query()->lazyByIdDesc(500) as $card) {
                yield [$card->code, $card->initial_balance, $card->remaining_balance, $card->currency_code, $card->is_active ? 'yes' : 'no', $card->expires_at?->format('Y-m-d'), $card->note, $card->created_at->format('Y-m-d')];
            }
        };

        return Csv::download('gift-cards-' . now()->format('Y-m-d') . '.csv', ['Code', 'Amount', 'Left', 'Currency', 'Active', 'Expires', 'Note', 'Issued'], $rows());
    }

    public function importExample()
    {
        return Csv::download('gift-cards-example.csv', array_values(self::COLUMNS), [['25.00', '', now()->addYear()->format('Y-m-d'), 'For Sana'], ['50.00', 'EID-SANA-2027', '', '']]);
    }

    /** One card per row. With one mistake in the file nothing is issued. */
    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|max:1024|extensions:csv,txt'], ['file.extensions' => 'The file must be a CSV file (.csv).']);

        $names = array_flip(array_map(mb_strtolower(...), self::COLUMNS));
        $columns = null;
        [$cards, $errors, $codes] = [[], [], []];
        foreach (Csv::rows($request->file('file')->getRealPath()) as $row => $cells) {
            if ($columns === null) {
                $columns = array_filter(array_map(fn ($title) => $names[mb_strtolower(trim($title))] ?? null, $cells));
                if (! in_array('amount', $columns, true) || count($columns) !== count(array_unique($columns))) {
                    throw ValidationException::withMessages(['file' => 'The first row must hold the column names, each once: ' . implode(', ', self::COLUMNS) . '. Amount is required.']);
                }
                continue;
            }
            if (trim(implode('', $cells)) === '') {
                continue;
            }
            if (count($cards) >= self::MAX_ROWS) {
                $errors[] = 'The file has more than ' . number_format(self::MAX_ROWS) . ' cards. Split it into smaller files.';
                break;
            }
            $data = array_fill_keys(array_keys(self::COLUMNS), null);
            foreach ($columns as $i => $column) {
                $data[$column] = Csv::plain(trim($cells[$i] ?? '')) ?: null;
            }
            $data['code'] = GiftCard::cleanCode($data['code']);
            $check = Validator::make($data, self::rules(), self::messages());
            foreach ($check->errors()->all() as $message) {
                $errors[] = "Row {$row}: {$message}";
            }
            if ($data['code'] !== '' && isset($codes[$data['code']])) {
                $errors[] = "Row {$row}: the code {$data['code']} is in the file twice.";
            }
            $codes[$data['code']] = true;
            $cards[] = $data;
        }
        if (! $cards && ! $errors) {
            $errors[] = 'The file has no gift cards.';
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => array_slice($errors, 0, 20)]);
        }

        DB::transaction(fn () => array_map($this->issue(...), $cards));
        $count = count($cards);
        ActivityLog::log('gift_card.issued', "Issued {$count} " . Str::plural('gift card', $count) . ' from a file');

        return redirect()->route('client.gift-cards.index')->with('success', "{$count} " . Str::plural('gift card', $count) . ' made.');
    }

    private function issue(array $data): GiftCard
    {
        return GiftCard::create([
            'code' => $data['code'] ?: GiftCard::newCode(),
            'currency_code' => Currency::current(),
            'initial_balance' => $data['amount'],
            'remaining_balance' => $data['amount'],
            'expires_at' => $data['expires_at'] ?? null ? Carbon::createFromFormat('!Y-m-d', $data['expires_at']) : null,
            'note' => $data['note'] ?? null,
        ]);
    }

    private static function rules(): array
    {
        return [
            'amount' => 'required|numeric|min:0.01|max:99999999',
            // Long enough that nobody finds one by trying.
            'code' => ['nullable', 'string', 'min:8', 'max:40', 'regex:' . GiftCard::CODE_PATTERN, TenantRule::unique('gift_cards', 'code')],
            'expires_at' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'note' => 'nullable|string|max:255',
        ];
    }

    private static function messages(): array
    {
        return ['code.regex' => 'A code can have letters, numbers and dashes.', 'code.unique' => 'You already have a gift card with this code.',
            'expires_at.date_format' => 'The last day must look like 2027-12-31.', 'expires_at.after_or_equal' => 'The last day is in the past.'];
    }
}
