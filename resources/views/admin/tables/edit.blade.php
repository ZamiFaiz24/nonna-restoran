@extends('layouts.admin')

@section('title', 'Edit Meja')

@push('styles')
<style>
    .page-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.5rem}
    .page-head .page-subtitle{margin:.35rem 0 0}
    .btn{display:inline-block;padding:.55rem .9rem;border:0;border-radius:.5rem;font:inherit;font-size:.9rem;font-weight:600;line-height:1.2;cursor:pointer;text-decoration:none}
    .btn--brand{background:var(--brand);color:#fff}
    .btn--muted{background:#E7E5E4;color:var(--ink)}
    .alert{padding:.8rem 1rem;border-radius:.5rem;margin-bottom:1rem;font-size:.9rem}
    .alert--error{background:#FEE2E2;color:#991B1B}
    .form-grid{display:grid;gap:1rem;max-width:680px}
    .field label{display:block;margin-bottom:.35rem;font-size:.85rem;font-weight:600}
    .field input[type="text"],.field input[type="number"],.field select{width:100%;padding:.55rem .7rem;border:1px solid #D6D3D1;border-radius:.5rem;background:#fff;color:var(--ink);font:inherit;font-size:.9rem}
    .field-error{display:block;margin-top:.25rem;color:#B91C1C;font-size:.8rem}
    .help{margin-top:.25rem;color:#78716C;font-size:.8rem}
    .form-actions{display:flex;align-items:center;gap:.6rem;margin-top:.25rem}
</style>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Edit Meja</h1>
            <p class="page-subtitle">Perbarui data meja.</p>
        </div>
        <a class="btn btn--muted" href="{{ route('admin.tables.index') }}">Kembali</a>
    </div>

    @if ($errors->any())
        <div class="alert alert--error">
            <ul style="margin:0;padding-left:1.1rem">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="form-grid" method="POST" action="{{ route('admin.tables.update', $table) }}">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="number">Nomor Meja</label>
            <input id="number" type="text" name="number" value="{{ old('number', $table->number) }}" required>
            @error('number')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="name">Nama</label>
            <input id="name" type="text" name="name" value="{{ old('name', $table->name) }}">
            @error('name')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="capacity">Kapasitas</label>
            <input id="capacity" type="number" name="capacity" value="{{ old('capacity', $table->capacity) }}" min="1" required>
            @error('capacity')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="qr_token">QR Token</label>
            <input id="qr_token" type="text" name="qr_token" value="{{ old('qr_token', $table->qr_token) }}">
            <div class="help">Biarkan kosong untuk mempertahankan token saat ini.</div>
            @error('qr_token')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status" required>
                <option value="available" @selected(old('status', $table->status) === 'available')>Tersedia</option>
                <option value="occupied" @selected(old('status', $table->status) === 'occupied')>Terisi</option>
                <option value="reserved" @selected(old('status', $table->status) === 'reserved')>Reservasi</option>
            </select>
            @error('status')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--brand">Simpan Perubahan</button>
            <a class="btn btn--muted" href="{{ route('admin.tables.index') }}">Batal</a>
        </div>
    </form>
@endsection
