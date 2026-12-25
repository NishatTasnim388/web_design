<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The ADMIN changes the company details shown in the footer and on the Contact page.
 *
 *   edit()    GET  /admin/settings
 *   update()  POST /admin/settings
 */
class SettingController extends Controller
{
    public function edit(): View
    {
        // config('company.*') already holds the saved values (see the LoadCompanySettings middleware)
        return view('admin.settings', ['fields' => Setting::FIELDS]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tagline' => ['required', 'string', 'max:200'],
            'address' => ['required', 'string', 'max:200'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:100'],
            'hours' => ['required', 'string', 'max:100'],
        ]);

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return back()->with('success', 'The company details were saved.');
    }
}
