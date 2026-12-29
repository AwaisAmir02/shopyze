<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Jobs\SendCampaign;
use App\Mail\Marketing\CampaignEmail;
use App\Models\ActivityLog;
use App\Models\CustomerSegment;
use App\Models\MarketingCampaign;
use App\Models\Tenant;
use App\Support\RichText;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Emails to the store's customers: write, preview, send once. */
class CampaignController extends Controller
{
    public function index()
    {
        return view('client.campaigns.index', ['campaigns' => MarketingCampaign::with('segment')->orderByRaw('sent_at IS NULL DESC')->latest('sent_at')->latest('id')->paginate(20)]);
    }

    public function create()
    {
        return $this->form(new MarketingCampaign);
    }

    public function edit(MarketingCampaign $campaign)
    {
        return $campaign->isSent() ? redirect()->route('client.campaigns.show', $campaign) : $this->form($campaign);
    }

    private function form(MarketingCampaign $campaign)
    {
        return view('client.campaigns.form', ['campaign' => $campaign, 'segments' => CustomerSegment::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new MarketingCampaign);
    }

    public function update(Request $request, MarketingCampaign $campaign)
    {
        return $campaign->isSent() ? $this->alreadySent($campaign) : $this->save($request, $campaign);
    }

    private function save(Request $request, MarketingCampaign $campaign)
    {
        $request->merge(['body' => RichText::sanitize($request->string('body'))]);
        $data = $request->validate([
            'subject' => 'required|string|max:150',
            'body' => ['required', 'string', 'max:' . RichText::MAX_LENGTH, fn ($attribute, $value, $fail) => RichText::isBlank($value) ? $fail('Write something in the email.') : null],
            'customer_segment_id' => ['nullable', TenantRule::exists('customer_segments')],
        ], ['body.required' => 'Write something in the email.']);
        $campaign->fill($data + ['customer_segment_id' => null])->save();

        return redirect()->route('client.campaigns.show', $campaign);
    }

    /** The preview, and after sending the record of it. */
    public function show(MarketingCampaign $campaign)
    {
        return view('client.campaigns.show', [
            'campaign' => $campaign,
            'recipients' => $campaign->isSent() ? null : $campaign->recipients()->count(),
            'preview' => (new CampaignEmail($campaign, app('tenant')))->render(),
        ]);
    }

    /** To the person who is signed in, to see it in a real mailbox. */
    public function test(MarketingCampaign $campaign)
    {
        $me = auth('client')->user();
        Mail::to($me->email)->send(new CampaignEmail($campaign, app('tenant')));

        return back()->with('success', "Test email sent to {$me->email}. Its unsubscribe link does nothing.");
    }

    public function send(MarketingCampaign $campaign)
    {
        $error = DB::transaction(function () use ($campaign) {
            // One at a time per store, so that neither a double click nor two campaigns at once get past the limit.
            Tenant::whereKey(app('tenant')->id)->lockForUpdate()->first();
            $campaign->refresh();
            if ($campaign->isSent()) {
                return 'This campaign was already sent.';
            }
            if ($campaign->lostSegment()) {
                return 'The segment of this campaign was deleted. Edit the campaign and choose who gets it.';
            }
            if (! $campaign->recipients()->exists()) {
                return 'Nobody would get this email: there are no customers in this group, or they have unsubscribed.';
            }
            if (MarketingCampaign::where('sent_at', '>', now()->subDay())->count() >= MarketingCampaign::MAX_PER_DAY) {
                return 'You can send ' . MarketingCampaign::MAX_PER_DAY . ' campaigns in 24 hours. Send this one later.';
            }
            $campaign->update(['audience' => $campaign->audienceName(), 'filters' => $campaign->segment?->filters()->toArray() ?? [], 'sent_at' => now()]);
            ActivityLog::log('campaign.sent', "Sent campaign \"{$campaign->subject}\" to {$campaign->audience}", $campaign);
        });
        if ($error) {
            return back()->with('error', $error);
        }
        SendCampaign::dispatch($campaign->id, $campaign->tenant_id);

        return redirect()->route('client.campaigns.show', $campaign)->with('success', 'Your campaign is on its way.');
    }

    public function destroy(MarketingCampaign $campaign)
    {
        if ($campaign->isSent()) {
            return $this->alreadySent($campaign);
        }
        $campaign->delete();

        return redirect()->route('client.campaigns.index')->with('success', 'Draft deleted.');
    }

    private function alreadySent(MarketingCampaign $campaign)
    {
        return redirect()->route('client.campaigns.show', $campaign)->with('error', 'This campaign was already sent, so it stays as it is.');
    }
}
