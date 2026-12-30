<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Mail\Marketing\CampaignEmail;
use App\Models\ActivityLog;
use App\Models\Automation;
use App\Models\Order;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/** Emails that go out by themselves (Automation). */
class AutomationController extends Controller
{
    public function index()
    {
        return view('client.automations.index', ['automations' => Automation::orderBy('id')->get(), 'sent' => Automation::sentCounts()]);
    }

    public function create()
    {
        return $this->isFull() ?? view('client.automations.form', ['automation' => new Automation(['trigger' => Automation::ORDER, 'order_status' => 'completed', 'days' => 7])]);
    }

    public function store(Request $request)
    {
        return $this->isFull() ?? $this->save($request, new Automation);
    }

    public function edit(Automation $automation)
    {
        $email = new CampaignEmail($automation, app('tenant'));

        return view('client.automations.form', ['automation' => $automation, 'subject' => $email->envelope()->subject, 'preview' => $email->render()]);
    }

    public function update(Request $request, Automation $automation)
    {
        return $this->save($request, $automation);
    }

    private function save(Request $request, Automation $automation)
    {
        $request->merge(['body' => RichText::sanitize($request->string('body'))]);
        $data = $request->validate([
            'trigger' => ['required', Rule::in(array_keys(Automation::TRIGGERS))],
            'order_status' => ['exclude_unless:trigger,' . Automation::ORDER, 'required', Rule::in(Order::STATUSES)],
            'days' => 'required|integer|min:1|max:' . Automation::MAX_DAYS,
            'subject' => 'required|string|max:150',
            'body' => ['required', 'string', 'max:' . RichText::MAX_LENGTH, fn ($attribute, $value, $fail) => RichText::isBlank($value) ? $fail('Write something in the email.') : null],
        ], ['body.required' => 'Write something in the email.']);
        $on = $request->boolean('on');
        $automation->fill($data + ['order_status' => null, 'on_since' => $on ? ($automation->on_since ?? now()) : null])->save();
        ActivityLog::log('automation.saved', "Saved automation \"{$automation->subject}\" (" . ($on ? 'on' : 'off') . ')', $automation);

        return redirect()->route('client.automations.edit', $automation)->with('success', $on ? 'Saved. It is on.' : 'Saved. It is off: turn it on when the email is ready.');
    }

    /** On or off, from the list. */
    public function toggle(Request $request, Automation $automation)
    {
        $on = $request->boolean('on');
        if ($on !== $automation->isOn()) {
            $automation->update(['on_since' => $on ? now() : null]);
            ActivityLog::log('automation.saved', "Turned automation \"{$automation->subject}\" " . ($on ? 'on' : 'off'), $automation);
        }

        return back()->with('success', "“{$automation->subject}” is " . ($on ? 'on.' : 'off.'));
    }

    /** To the person who is signed in, to see it in a real mailbox. */
    public function test(Automation $automation)
    {
        $me = auth('client')->user();
        Mail::to($me->email)->send(new CampaignEmail($automation, app('tenant')));

        return back()->with('success', "Test email sent to {$me->email}. Its unsubscribe link does nothing.");
    }

    public function destroy(Automation $automation)
    {
        $automation->delete();
        ActivityLog::log('automation.deleted', "Deleted automation \"{$automation->subject}\"");

        return redirect()->route('client.automations.index')->with('success', 'Automation deleted.');
    }

    private function isFull()
    {
        return Automation::count() >= Automation::MAX_PER_STORE
            ? redirect()->route('client.automations.index')->with('error', 'You have ' . Automation::MAX_PER_STORE . ' automations, the most a store can have. Delete one first.')
            : null;
    }
}
