@extends('layouts.client')

@section('title', 'Testimonials')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-ink">Testimonials</h1>
            <p class="text-sm text-muted">Customer reviews shown on your storefront and used for product ratings.</p>
        </div>
        <a href="{{ route('client.appearance.testimonials.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-accent hover:bg-accent-hover text-ink text-sm font-bold rounded-xl transition-colors">
            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Testimonial
        </a>
    </div>

    <div class="bg-white border border-line rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line">
                <thead class="bg-surface">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-6 py-4">Customer</th>
                        <th class="px-6 py-4">Rating</th>
                        <th class="px-6 py-4">Product</th>
                        <th class="px-6 py-4">Body</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @forelse($testimonials as $t)
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-4">
                                <span class="font-semibold text-ink">{{ $t->customer_name }}</span>
                                @if($t->verified)
                                    <span class="ml-1 text-[9px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded uppercase">Verified</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $t->rating ? str_repeat('★', $t->rating) . str_repeat('☆', 5 - $t->rating) : '—' }}</td>
                            <td class="px-6 py-4 text-muted">{{ $t->product?->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-muted max-w-xs truncate">{{ $t->body }}</td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('client.appearance.testimonials.edit', $t) }}" class="inline-flex px-3 py-1.5 bg-surface hover:bg-line text-ink text-xs font-semibold rounded-lg transition-colors">
                                    Edit
                                </a>
                                <form action="{{ route('client.appearance.testimonials.destroy', $t) }}" method="POST" class="inline" onsubmit="return confirm('Delete this testimonial?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-lg transition-colors">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-muted">No testimonials yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($testimonials->hasPages())
            <div class="px-6 py-4 border-t border-line bg-surface">
                {{ $testimonials->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
