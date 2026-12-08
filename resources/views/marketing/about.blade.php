@extends('marketing.layout')

@section('title', 'About Shopyze & Contact Us')

@section('content')
<section class="py-16 bg-white px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto space-y-12">
        <!-- Header -->
        <div class="text-center space-y-4">
            <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight">About Shopyze</h1>
            <p class="text-lg text-slate-500">We empower independent merchants to build, launch, and grow their own digital stores.</p>
        </div>

        <!-- Details -->
        <div class="prose prose-slate max-w-none space-y-6">
            <h3 class="text-xl font-bold text-slate-900">Our Mission</h3>
            <p class="text-slate-600 leading-relaxed">
                Shopyze was built to democratize e-commerce. We believe starting an online business should not require a dedicated software engineering team. By resolving the complexities of tenant data isolation, database management, and domain routing under the hood, we allow you to focus entirely on what matters most: your products and your customers.
            </p>

            <h3 class="text-xl font-bold text-slate-900">Platform Features</h3>
            <ul class="list-disc pl-5 space-y-2 text-slate-600">
                <li>Multi-Tenant isolation powered by Laravel Global Scoping.</li>
                <li>Dynamic subdomains (e.g. <code>yourstore.{{ \App\Support\TenantUrl::centralDomain() }}</code>) and verified custom domain integrations.</li>
                <li>Comprehensive merchant inventory systems featuring custom multi-option product variants.</li>
                <li>Simulated Stripe payment gateway processing for storefront checkouts and billing invoices.</li>
            </ul>
        </div>

        <!-- Contact Form Card -->
        <div class="bg-slate-50 border border-slate-100 rounded-3xl p-8 space-y-6">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Get in Touch</h3>
                <p class="text-xs text-slate-400">Have questions about subscription tiers, enterprise scaling, or custom domains? Send us a message.</p>
            </div>
            
            <form action="#" method="GET" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Your Name</label>
                    <input type="text" required placeholder="John Doe" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email Address</label>
                    <input type="email" required placeholder="john@example.com" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Message</label>
                    <textarea rows="4" required placeholder="Describe your inquiry..." class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs"></textarea>
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="button" onclick="alert('Message simulation received! We will get back to you shortly.')" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-colors">
                        Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
