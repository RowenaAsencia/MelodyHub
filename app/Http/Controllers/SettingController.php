<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Store settings, saved in the settings table. Admin only. */
class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit', ['settings' => Setting::pluck('value', 'key')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'store_name' => 'required|string|max:100',
            'store_address' => 'nullable|string|max:255',
            'contact_number' => 'nullable|string|max:30',
            'store_email' => 'nullable|email|max:150',
            'low_stock_threshold' => 'required|integer|min:0|max:100000',
            'store_logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_logo' => 'nullable|boolean',
        ]);

        $oldLogo = Setting::get('store_logo');
        $newLogo = $request->hasFile('store_logo') ? $request->file('store_logo')->store('settings', 'public') : null;

        DB::transaction(function () use ($data, $newLogo, $request) {
            foreach (['store_name', 'store_address', 'contact_number', 'store_email', 'low_stock_threshold'] as $key) {
                Setting::put($key, $data[$key] ?? null);
            }
            if ($newLogo) {
                Setting::put('store_logo', $newLogo);
            } elseif ($request->boolean('remove_logo')) {
                Setting::put('store_logo', null);
            }
        });

        if ($oldLogo && ($newLogo || $request->boolean('remove_logo'))) {
            Storage::disk('public')->delete($oldLogo);
        }

        return back()->with('success', 'Settings saved successfully.');
    }
}
