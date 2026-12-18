<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->groupBy('group');
        $hasOrbitApiKey = trim((string) setting('orbit_api_key')) !== '';
        $hasBloggerApiKey = trim((string) setting('blogger_api_key', config('services.blogger.key'))) !== '';

        return view('admin.settings.index', compact('settings', 'hasOrbitApiKey', 'hasBloggerApiKey'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'site_logo' => 'nullable|file|mimes:png,jpg,jpeg,webp,svg|max:2048',
            'footer_logo' => 'nullable|file|mimes:png,jpg,jpeg,webp,svg|max:2048',
            'site_favicon' => 'nullable|file|mimes:png,jpg,jpeg,webp,svg,ico|max:1024',
            'contact_email' => 'nullable|email|max:255',
            'google_reviews_url' => 'nullable|url|max:1000',
            'orbit_api_url' => 'nullable|url|max:1000',
        ]);

        if ($request->hasFile('site_logo')) {
            $file = $request->file('site_logo');
            $base64 = 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
            Setting::setValue('site_logo', $base64, 'general');
        }

        if ($request->hasFile('footer_logo')) {
            $file = $request->file('footer_logo');
            $base64 = 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
            Setting::setValue('footer_logo', $base64, 'footer');
        }

        if ($request->hasFile('site_favicon')) {
            $file = $request->file('site_favicon');
            $base64 = 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
            Setting::setValue('site_favicon', $base64, 'general');
        }

        $secretKeys = ['orbit_api_key', 'blogger_api_key'];
        $data = $request->except([
            '_token',
            '_method',
            'site_logo',
            'footer_logo',
            'site_favicon',
            'clear_orbit_api_key',
            'clear_blogger_api_key',
        ]);

        foreach ($data as $key => $value) {
            if (in_array($key, $secretKeys, true)) {
                $clearField = 'clear_' . $key;
                if ($request->boolean($clearField)) {
                    $value = '';
                } elseif (trim((string) $value) === '') {
                    // Preserve existing stored secret when field is submitted blank
                    continue;
                }
            }

            $group = 'general';
            if (str_starts_with($key, 'contact_')) $group = 'contact';
            if (str_starts_with($key, 'social_')) $group = 'social';
            if (str_starts_with($key, 'footer_')) $group = 'footer';
            if (str_starts_with($key, 'stats_')) $group = 'stats';
            if (str_starts_with($key, 'hero_')) $group = 'hero';
            if (str_starts_with($key, 'blogger_')) $group = 'blogger';
            if (str_starts_with($key, 'orbit_')) $group = 'whatsapp';

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group]
            );
        }

        // Handle explicit clear checkbox even if secret input was omitted
        foreach ($secretKeys as $secretKey) {
            if ($request->boolean('clear_' . $secretKey)) {
                $group = $secretKey === 'blogger_api_key' ? 'blogger' : 'whatsapp';
                Setting::updateOrCreate(['key' => $secretKey], ['value' => '', 'group' => $group]);
            }
        }

        Setting::clearCache();

        return redirect()->back()->with('success', 'Pengaturan website berhasil diperbarui.');
    }
}
