{{-- DNS ownership instructions for a pending custom Domain. Expects $domain. --}}
<div class="mt-3 rounded-lg border border-amber-100 bg-amber-50/60 p-4 text-sm text-slate-700 space-y-3">
    <p>
        Add a <strong>TXT</strong> record for
        <code class="font-mono text-xs bg-white border border-slate-200 rounded px-1.5 py-0.5 break-all">{{ $domain->verificationRecordName() }}</code>
        with value
        <code class="font-mono text-xs bg-white border border-slate-200 rounded px-1.5 py-0.5 break-all select-all">{{ $domain->verification_token }}</code>,
        then click <strong>Verify</strong>.
    </p>
    <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-1 text-xs">
        <dt class="font-semibold text-slate-500">Type</dt>
        <dd class="font-mono">TXT</dd>
        <dt class="font-semibold text-slate-500">Name / Host</dt>
        <dd class="font-mono break-all select-all">{{ \App\Models\Domain::VERIFY_RECORD_PREFIX }}.{{ $domain->domain }}</dd>
        <dt class="font-semibold text-slate-500">Value</dt>
        <dd class="font-mono break-all select-all">{{ $domain->verification_token }}</dd>
    </dl>
    <p class="text-xs text-slate-500">
        Many DNS panels append your domain to the Name automatically: there, type the name without your
        domain at the end (for a root domain such as <span class="font-mono">mystore.com</span> that is just
        <code class="font-mono">{{ \App\Models\Domain::VERIFY_RECORD_PREFIX }}</code>).
        DNS changes can take a while to propagate.
        @if($domain->last_checked_at)
            Last checked {{ $domain->last_checked_at->diffForHumans() }}: record not found or value did not match.
        @endif
    </p>
    <p class="text-xs text-slate-500">
        The domain stays inactive until verified. Its own DNS (A/CNAME record) must also point to the platform's server.
    </p>
</div>
