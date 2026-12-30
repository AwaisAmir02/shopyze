<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Mail\Marketing\CampaignEmail;
use App\Models\ActivityLog;
use App\Models\Automation;
use App\Models\Customer;
use App\Models\Order;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/** What the store wants done by itself: emails and tags (Automation). */
class AutomationController extends Controller
{
    public function index()
    {
        return view('client.automations.index', ['automations' => Automation::orderBy('id')->get(), 'sent' => Automation::sentCounts()]);
    }

    public function create()
    {
        return $this->isFull() ?? view('client.automations.form', ['automation' => new Automation(['trigger' => Automation::ORDER, 'order_status' => 'completed', 'days' => 7]), 'tags' => Customer::usedTags()]);
    }

    public function store(Request $request)
    {
        return $this->isFull() ?? $this->save($request, new Automation);
    }

    public function edit(Automation $automation)
    {
        if (! $automation->sends_email) {
            return view('client.automations.form', ['automation' => $automation, 'tags' => Customer::usedTags()]);
        }
        $email = new CampaignEmail($automation, app('tenant'));

        return view('client.automations.form', ['automation' => $automation, 'tags' => Customer::usedTags(), 'subject' => $email->envelope()->subject, 'preview' => $email->render()]);
    }

    public function update(Request $request, Automation $automation)
    {
        return $this->save($request, $automation);
    }

    private function save(Request $request, Automation $automation)
    {
        $request->merge(['body' => RichText::sanitize($request->string('body')), 'actions' => array_values((array) $request->input('actions', ['email']))]);
        $tag = ['string', 'max:40', 'not_regex:/[,\n]/'];
        $data = $request->validate([
            'trigger' => ['required', Rule::in(array_keys(Automation::TRIGGERS))],
            'order_status' => ['exclude_unless:trigger,' . Automation::ORDER, 'required', Rule::in(Order::STATUSES)],
            'timing' => 'nullable|in:now,later',
            'days' => 'exclude_if:timing,now|required|integer|min:1|max:' . Automation::MAX_DAYS,
            'min_total' => 'exclude_if:trigger,' . Automation::CUSTOMER . '|nullable|numeric|min:0.01|max:99999999',
            'customer_tag' => ['nullable', ...$tag, function ($attribute, $value, $fail) use ($request) {
                if ($request->input('trigger') === Automation::CUSTOMER && $request->input('timing') === 'now') {
                    $fail('A new customer has no tags yet. Choose some days, or leave the tag empty.');
                }
            }],
            'actions' => 'required|array',
            'actions.*' => 'in:email,tag',
            'add_tag' => [Rule::excludeIf(! in_array('tag', $request->input('actions'), true)), 'required', ...$tag],
            'subject' => [$noEmail = Rule::excludeIf(! in_array('email', $request->input('actions'), true)), 'required', 'string', 'max:150'],
            'body' => [$noEmail, 'required', 'string', 'max:' . RichText::MAX_LENGTH, fn ($attribute, $value, $fail) => RichText::isBlank($value) ? $fail('Write something in the email.') : null],
        ], ['body.required' => 'Write something in the email.', 'actions.required' => 'Choose what it does: send an email, tag the customer, or both.', 'not_regex' => 'One tag only, without a comma.', 'add_tag.required' => 'Write the tag that customers get.'], ['min_total' => 'order total', 'customer_tag' => 'tag', 'add_tag' => 'tag']);
        $on = $request->boolean('on');
        foreach (['customer_tag', 'add_tag'] as $field) {
            $data[$field] = Customer::cleanTags($data[$field] ?? null);
        }
        $data['sends_email'] = in_array('email', $data['actions'], true);
        $words = $data['sends_email'] ? [] : ['subject' => null, 'body' => null];
        unset($data['actions'], $data['timing']);
        $automation->fill($data + $words + ['order_status' => null, 'days' => 0, 'min_total' => null, 'on_since' => $on ? ($automation->on_since ?? now()) : null])->save();
        ActivityLog::log('automation.saved', "Saved automation \"{$automation->name()}\" (" . ($on ? 'on' : 'off') . ')', $automation);

        return redirect()->route('client.automations.edit', $automation)->with('success', $on ? 'Saved. It is on.' : 'Saved. It is off: turn it on when it is ready.');
    }

    /** On or off, from the list. */
    public function toggle(Request $request, Automation $automation)
    {
        $on = $request->boolean('on');
        if ($on !== $automation->isOn()) {
            $automation->update(['on_since' => $on ? now() : null]);
            ActivityLog::log('automation.saved', "Turned automation \"{$automation->name()}\" " . ($on ? 'on' : 'off'), $automation);
        }

        return back()->with('success', "“{$automation->name()}” is " . ($on ? 'on.' : 'off.'));
    }

    /** To the person who is signed in, to see it in a real mailbox. */
    public function test(Automation $automation)
    {
        abort_unless($automation->sends_email, 404);
        $me = auth('client')->user();
        Mail::to($me->email)->send(new CampaignEmail($automation, app('tenant')));

        return back()->with('success', "Test email sent to {$me->email}. Its unsubscribe link does nothing.");
    }

    public function destroy(Automation $automation)
    {
        $automation->delete();
        ActivityLog::log('automation.deleted', "Deleted automation \"{$automation->name()}\"");

        return redirect()->route('client.automations.index')->with('success', 'Automation deleted.');
    }

    private function isFull()
    {
        return Automation::count() >= Automation::MAX_PER_STORE
            ? redirect()->route('client.automations.index')->with('error', 'You have ' . Automation::MAX_PER_STORE . ' automations, the most a store can have. Delete one first.')
            : null;
    }
}
