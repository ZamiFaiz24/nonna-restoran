@extends('layouts.admin')

@section('title', 'Pengaturan')

@push('styles')
<style>
    .page-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.5rem}
    .page-head .page-subtitle{margin:.35rem 0 0}
    .btn{display:inline-block;padding:.55rem .9rem;border:0;border-radius:.5rem;font:inherit;font-size:.9rem;font-weight:600;line-height:1.2;cursor:pointer;text-decoration:none}
    .btn--brand{background:var(--brand);color:#fff}
    .btn--muted{background:#E7E5E4;color:var(--ink)}
    .btn--danger{background:#B91C1C;color:#fff}
    .btn--sm{padding:.35rem .6rem;font-size:.8rem}
    .panel{background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:.75rem;overflow:hidden}
    .table{width:100%;border-collapse:collapse;font-size:.9rem}
    .table th,.table td{padding:.75rem 1rem;text-align:left;border-bottom:1px solid #E7E5E4;vertical-align:middle}
    .table th{background:#F5F1EA;font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;color:#78716C}
    .table tbody tr:last-child td{border-bottom:0}
    .actions{display:flex;align-items:center;gap:.4rem}
    .alert{padding:.8rem 1rem;border-radius:.5rem;margin-bottom:1rem;font-size:.9rem}
    .alert--success{background:#DCFCE7;color:#166534}
    .alert--error{background:#FEE2E2;color:#991B1B}
    .muted{color:#78716C}
    .group-title{margin:1.5rem 0 .6rem;font-size:1rem;text-transform:capitalize}
    .mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.85rem}
    .value-cell{max-width:420px;word-break:break-word}
    .form-grid{display:grid;gap:1rem;max-width:680px}
    .field label{display:block;margin-bottom:.35rem;font-size:.85rem;font-weight:600}
    .field input[type="text"],.field textarea{width:100%;padding:.55rem .7rem;border:1px solid #D6D3D1;border-radius:.5rem;background:#fff;color:var(--ink);font:inherit;font-size:.9rem}
    .field textarea{min-height:100px;resize:vertical}
    .field-error{display:block;margin-top:.25rem;color:#B91C1C;font-size:.8rem}
    .help{margin-top:.25rem;color:#78716C;font-size:.8rem}
    .form-actions{display:flex;align-items:center;gap:.6rem;margin-top:.25rem}
    .add-panel{padding:1.25rem;margin-top:1.5rem}
</style>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Pengaturan</h1>
            <p class="page-subtitle">Kelola pengaturan aplikasi berdasarkan grup.</p>
        </div>
        <a class="btn btn--brand" href="#tambah-setting">Tambah Setting</a>
    </div>

    @if (session('success'))
        <div class="alert alert--success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert--error">{{ session('error') }}</div>
    @endif

    @forelse ($settings as $group => $items)
        <h2 class="group-title">{{ $group ?: 'Umum' }}</h2>

        <div class="panel">
            <table class="table">
                <thead>
                    <tr>
                        <th>Key</th>
                        <th>Value</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $setting)
                        <tr>
                            <td><span class="mono">{{ $setting->key }}</span></td>
                            <td class="value-cell">{{ $setting->value !== null && $setting->value !== '' ? $setting->value : '-' }}</td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn--muted btn--sm" href="{{ route('admin.settings.edit', $setting) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.settings.destroy', $setting) }}" onsubmit="return confirm('Hapus pengaturan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <div class="panel" style="padding:1rem">
            <span class="muted">Belum ada pengaturan.</span>
        </div>
    @endforelse

    <div class="panel add-panel" id="tambah-setting">
        <h2 class="group-title" style="margin-top:0">Tambah Setting</h2>

        <form class="form-grid" method="POST" action="{{ route('admin.settings.store') }}">
            @csrf

            <div class="field">
                <label for="group">Group</label>
                <input id="group" type="text" name="group" value="{{ old('group') }}" placeholder="contoh: general" required>
                @error('group')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="key">Key</label>
                <input id="key" type="text" name="key" value="{{ old('key') }}" placeholder="contoh: restaurant_name" required>
                @error('key')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="value">Value</label>
                <textarea id="value" name="value">{{ old('value') }}</textarea>
                @error('value')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--brand">Simpan</button>
            </div>
        </form>
    </div>
@endsection
