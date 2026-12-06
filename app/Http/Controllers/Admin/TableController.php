<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TableController extends Controller
{
    /**
     * Display a listing of tables.
     */
    public function index(): View
    {
        $tables = RestaurantTable::query()
            ->orderBy('number')
            ->get();

        return view('admin.tables.index', compact('tables'));
    }

    /**
     * Show the form for creating a new table.
     */
    public function create(): View
    {
        return view('admin.tables.create');
    }

    /**
     * Store a newly created table.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:50', Rule::unique('restaurant_tables', 'number')],
            'name' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1'],
            'qr_token' => ['nullable', 'uuid', Rule::unique('restaurant_tables', 'qr_token')],
            'status' => ['required', Rule::in(['available', 'occupied', 'reserved'])],
        ]);

        $validated['qr_token'] = $validated['qr_token'] ?? (string) Str::uuid();

        RestaurantTable::query()->create($validated);

        return redirect()
            ->route('admin.tables.index')
            ->with('success', 'Meja berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the given table.
     */
    public function edit(RestaurantTable $table): View
    {
        return view('admin.tables.edit', compact('table'));
    }

    /**
     * Update the given table.
     */
    public function update(Request $request, RestaurantTable $table): RedirectResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:50', Rule::unique('restaurant_tables', 'number')->ignore($table->id)],
            'name' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1'],
            'qr_token' => ['nullable', 'uuid', Rule::unique('restaurant_tables', 'qr_token')->ignore($table->id)],
            'status' => ['required', Rule::in(['available', 'occupied', 'reserved'])],
        ]);

        if (blank($validated['qr_token'] ?? null)) {
            unset($validated['qr_token']);
        }

        $table->update($validated);

        return redirect()
            ->route('admin.tables.index')
            ->with('success', 'Meja berhasil diperbarui.');
    }

    /**
     * Remove the given table.
     */
    public function destroy(RestaurantTable $table): RedirectResponse
    {
        $table->delete();

        return redirect()
            ->route('admin.tables.index')
            ->with('success', 'Meja berhasil dihapus.');
    }
}
