<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\TenantRule;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    public function index()
    {
        $testimonials = Testimonial::with('product')->orderBy('created_at', 'desc')->paginate(15);
        return view('client.appearance.testimonials.index', compact('testimonials'));
    }

    public function create()
    {
        $products = Product::orderBy('name')->get();
        return view('client.appearance.testimonials.create', compact('products'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $testimonial = Testimonial::create($data);

        ActivityLog::log('testimonial.created', "Added testimonial from \"{$testimonial->customer_name}\"", $testimonial);

        return redirect()->route('client.appearance.testimonials.index')->with('success', 'Testimonial added.');
    }

    public function edit(Testimonial $testimonial)
    {
        $products = Product::orderBy('name')->get();
        return view('client.appearance.testimonials.edit', compact('testimonial', 'products'));
    }

    public function update(Request $request, Testimonial $testimonial)
    {
        $testimonial->update($this->validated($request));

        ActivityLog::log('testimonial.updated', "Updated testimonial from \"{$testimonial->customer_name}\"", $testimonial);

        return redirect()->route('client.appearance.testimonials.index')->with('success', 'Testimonial updated.');
    }

    public function destroy(Testimonial $testimonial)
    {
        $name = $testimonial->customer_name;
        $testimonial->delete();

        ActivityLog::log('testimonial.deleted', "Deleted testimonial from \"{$name}\"");

        return redirect()->route('client.appearance.testimonials.index')->with('success', 'Testimonial removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:255',
            'verified' => 'nullable|boolean',
            'title' => 'nullable|string|max:255',
            'body' => 'required|string|max:2000',
            'rating' => 'nullable|integer|min:1|max:5',
            'image_url' => 'nullable|url|max:500',
            'product_id' => ['nullable', TenantRule::exists('products')],
        ]);

        $data['verified'] = $request->boolean('verified');

        return $data;
    }
}
