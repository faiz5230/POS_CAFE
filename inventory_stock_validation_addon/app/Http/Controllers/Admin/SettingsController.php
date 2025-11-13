<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = AppSetting::orderBy('key')->get();
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        foreach ($request->input('settings', []) as $key => $value) {
            $setting = AppSetting::where('key', $key)->first();
            if (!$setting) continue;

            // Boolean: checkbox tidak dikirim kalau unchecked
            if ($setting->type === 'boolean') {
                $value = $request->has("settings.$key") ? '1' : '0';
            }

            $setting->update(['value' => $value]);
            cache()->forget("app_setting:{$key}");
        }

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
