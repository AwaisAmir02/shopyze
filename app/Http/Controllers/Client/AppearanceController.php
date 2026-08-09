<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class AppearanceController extends Controller
{
    /**
     * Show the appearance customization form.
     */
    public function edit()
    {
        $tenant = app('tenant');
        return view('client.settings.appearance', compact('tenant'));
    }

    /**
     * Update the appearance customization settings.
     */
    public function update(Request $request)
    {
        $tenant = app('tenant');

        $data = $request->validate([
            'logo_path' => 'nullable|string|max:500',
            'banner_path' => 'nullable|string|max:500',
            'accent_color' => 'required|string|max:10|regex:/^#[0-9a-fA-F]{6}$/',
            'tagline' => 'nullable|string|max:255',
            'subheadline' => 'nullable|string|max:255',
            'logo_file' => 'nullable|image|max:2048',
            'banner_file' => 'nullable|image|max:4096',
        ]);

        // Process File Uploads if available
        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')->store('uploads', 'public');
            $data['logo_path'] = '/storage/' . $path;
        }

        if ($request->hasFile('banner_file')) {
            $path = $request->file('banner_file')->store('uploads', 'public');
            $data['banner_path'] = '/storage/' . $path;
        }

        // Clean up input fields that might be null
        unset($data['logo_file']);
        unset($data['banner_file']);

        $tenant->update($data);

        ActivityLog::log('appearance.updated', 'Updated store branding/appearance settings', $tenant);

        return redirect()->back()->with('success', 'Store theme appearance settings updated successfully!');
    }
}
