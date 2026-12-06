<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Display all settings grouped by their group.
     */
    public function index(): View
    {
        $settings = Setting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->groupBy('group');

        return view('admin.settings.index', compact('settings'));
    }

    /**
     * Settings are created inline from the index page.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('admin.settings.index');
    }

    /**
     * Store a newly created setting.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'group' => ['required', 'string', 'max:255'],
            'key' => ['required', 'string', 'max:255', Rule::unique('settings', 'key')],
            'value' => ['nullable', 'string'],
        ]);

        Setting::query()->create($validated);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Pengaturan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the given setting.
     */
    public function edit(Setting $setting): View
    {
        return view('admin.settings.edit', compact('setting'));
    }

    /**
     * Update the given setting.
     */
    public function update(Request $request, Setting $setting): RedirectResponse
    {
        $validated = $request->validate([
            'group' => ['required', 'string', 'max:255'],
            'key' => ['required', 'string', 'max:255', Rule::unique('settings', 'key')->ignore($setting->id)],
            'value' => ['nullable', 'string'],
        ]);

        $setting->update($validated);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Pengaturan berhasil diperbarui.');
    }

    /**
     * Remove the given setting.
     */
    public function destroy(Setting $setting): RedirectResponse
    {
        $setting->delete();

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Pengaturan berhasil dihapus.');
    }
}
