<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * Download the QR code for the given table.
     */
    public function qrDownload(RestaurantTable $table): StreamedResponse
    {
        if (blank($table->qr_token)) {
            abort(404, 'QR token meja belum tersedia.');
        }

        $url = request()->getSchemeAndHttpHost()
            .route('table.enter', ['token' => $table->qr_token], false);
        $filename = 'qr-meja-'.(Str::slug((string) $table->number) ?: $table->getKey());

        $png = $this->buildQrPng($url);

        if ($png !== null) {
            return response()->streamDownload(
                static function () use ($png): void {
                    echo $png;
                },
                $filename.'.png',
                ['Content-Type' => 'image/png'],
            );
        }

        $text = implode(PHP_EOL, [
            'QR Meja '.$table->number,
            'Token: '.$table->qr_token,
            'URL: '.$url,
            '',
            'Install paket endroid/qr-code untuk mengunduh QR dalam format PNG.',
        ]).PHP_EOL;

        return response()->streamDownload(
            static function () use ($text): void {
                echo $text;
            },
            $filename.'.txt',
            ['Content-Type' => 'text/plain; charset=UTF-8'],
        );
    }

    /**
     * Build a PNG QR code when the endroid/qr-code package is available.
     */
    private function buildQrPng(string $url): ?string
    {
        if (
            class_exists(Builder::class)
            && class_exists(PngWriter::class)
        ) {
            try {
                $result = (new Builder(
                    writer: new PngWriter,
                    data: $url,
                    size: 600,
                    margin: 20,
                ))->build();

                return $result->getString();
            } catch (\Throwable) {
                // Try the legacy writer API below.
            }
        }

        if (
            class_exists(QrCode::class)
            && class_exists(PngWriter::class)
        ) {
            try {
                $qrCode = QrCode::create($url)
                    ->setSize(600)
                    ->setMargin(20);

                return (new PngWriter)
                    ->write($qrCode)
                    ->getString();
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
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
