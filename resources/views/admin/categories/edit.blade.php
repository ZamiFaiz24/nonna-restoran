@extends('layouts.admin')

@section('title', 'Edit Kategori')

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
    .field input[type="text"],.field input[type="number"],.field textarea{width:100%;padding:.55rem .7rem;border:1px solid #D6D3D1;border-radius:.5rem;background:#fff;color:var(--ink);font:inherit;font-size:.9rem}
    .field textarea{min-height:110px;resize:vertical}
    .field--check{display:flex;align-items:center;gap:.5rem}
    .field--check label{margin:0}
    .field--check input{width:auto}
    .field-error{display:block;margin-top:.25rem;color:#B91C1C;font-size:.8rem}
    .help{margin-top:.25rem;color:#78716C;font-size:.8rem}
    .form-actions{display:flex;align-items:center;gap:.6rem;margin-top:.25rem}
</style>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Edit Kategori</h1>
            <p class="page-subtitle">Perbarui data kategori.</p>
        </div>
        <a class="btn btn--muted" href="{{ route('admin.categories.index') }}">Kembali</a>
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

    <form class="form-grid" method="POST" action="{{ route('admin.categories.update', $category) }}">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="name">Nama</label>
            <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" required>
            @error('name')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="slug">Slug</label>
            <input id="slug" type="text" name="slug" value="{{ old('slug', $category->slug) }}" required>
            @error('slug')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="description">Deskripsi</label>
            <textarea id="description" name="description">{{ old('description', $category->description) }}</textarea>
            @error('description')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="sort_order">Urutan</label>
            <input id="sort_order" type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order) }}" min="0" required>
            @error('sort_order')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field field--check">
            <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))>
            <label for="is_active">Aktif</label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--brand">Simpan Perubahan</button>
            <a class="btn btn--muted" href="{{ route('admin.categories.index') }}">Batal</a>
        </div>
    </form>
@endsection
