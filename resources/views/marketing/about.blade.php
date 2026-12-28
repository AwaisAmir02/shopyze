@extends('marketing.layout')

@section('title', 'About Us and Contact | GetShopyze')
@section('description', 'Learn what GetShopyze is and why we built it, or send us a message with your questions about plans, custom domains and your online store.')

@section('content')
<section class="py-16 bg-white px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto space-y-12">
        <!-- Header -->
        <div class="text-center space-y-4">
            <h1 class="text-4xl font-extrabold text-ink tracking-tight">About GetShopyze</h1>
            <p class="text-lg text-muted">We empower independent merchants to build, launch, and grow their own digital stores.</p>
        </div>

        <!-- Details -->
        <div class="max-w-none space-y-6">
            <h3 class="text-xl font-bold text-ink">Our Mission</h3>
            <p class="text-muted leading-relaxed">
                GetShopyze was built to democratize e-commerce. We believe starting an online business should not require a dedicated software engineering team. By resolving the complexities of tenant data isolation, database management, and domain routing under the hood, we allow you to focus entirely on what matters most: your products and your customers.
            </p>

            <h3 class="text-xl font-bold text-ink">Platform Features</h3>
            <ul class="list-disc pl-5 space-y-2 text-muted">
                <li>Multi-Tenant isolation powered by Laravel Global Scoping.</li>
                <li>Dynamic subdomains (e.g. <code>yourstore.{{ \App\Support\TenantUrl::centralDomain() }}</code>) and verified custom domain integrations.</li>
                <li>Comprehensive merchant inventory systems featuring custom multi-option product variants.</li>
                <li>Simulated Stripe payment gateway processing for storefront checkouts and billing invoices.</li>
                            </ul>
        </div>

        <!-- Contact Form Card -->
        <div id="contact" class="bg-surface border border-line rounded-3xl p-8 space-y-6 scroll-mt-24">
            <div>
                <h3 class="text-lg font-bold text-ink">Get in Touch</h3>
                <p class="text-xs text-muted">Have questions about subscription tiers, enterprise scaling, or custom domains? Send us a message.</p>
            </div>

            @if ($errors->any())
                <div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-lg">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('marketing.contact') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                {{-- Honeypot: hidden from people, bots tend to fill it --}}
                <div class="hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
                </div>
                <div>
                    <label for="contact_name" class="block text-xs font-semibold text-muted mb-1">Your Name</label>
                    <input type="text" id="contact_name" name="name" required maxlength="100" value="{{ old('name') }}" placeholder="John Doe" class="w-full px-3 py-2 border border-line rounded-lg text-xs">
                </div>
                <div>
                    <label for="contact_email" class="block text-xs font-semibold text-muted mb-1">Email Address</label>
                    <input type="email" id="contact_email" name="email" required value="{{ old('email') }}" placeholder="john@example.com" class="w-full px-3 py-2 border border-line rounded-lg text-xs">
                </div>
                <div class="sm:col-span-2">
                    <label for="contact_message" class="block text-xs font-semibold text-muted mb-1">Message</label>
                    <textarea id="contact_message" name="message" rows="4" required minlength="10" maxlength="5000" placeholder="Describe your inquiry..." class="w-full px-3 py-2 border border-line rounded-lg text-xs">{{ old('message') }}</textarea>
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="px-5 py-2 bg-accent hover:bg-[#ff8059] text-ink text-xs font-bold rounded-lg transition-colors">
                        Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
