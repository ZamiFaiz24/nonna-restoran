@extends('layouts.admin')

@section('title', 'Edit Menu')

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
    .field input[type="text"],.field input[type="number"],.field input[type="file"],.field select,.field textarea{width:100%;padding:.55rem .7rem;border:1px solid #D6D3D1;border-radius:.5rem;background:#fff;color:var(--ink);font:inherit;font-size:.9rem}
    .field textarea{min-height:110px;resize:vertical}
    .field--check{display:flex;align-items:center;gap:.5rem}
    .field--check label{margin:0}
    .field--check input{width:auto}
    .field-error{display:block;margin-top:.25rem;color:#B91C1C;font-size:.8rem}
    .help{margin-top:.25rem;color:#78716C;font-size:.8rem}
    .form-actions{display:flex;align-items:center;gap:.6rem;margin-top:.25rem}
    .thumb{width:96px;height:96px;object-fit:cover;border-radius:.5rem;border:1px solid #E7E5E4;margin-bottom:.5rem}
</style>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Edit Menu</h1>
            <p class="page-subtitle">Perbarui data menu.</p>
        </div>
        <a class="btn btn--muted" href="{{ route('admin.menus.index') }}">Kembali</a>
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

    <form class="form-grid" method="POST" action="{{ route('admin.menus.update', $menu) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="category_id">Kategori</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Pilih Kategori --</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $menu->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="name">Nama</label>
            <input id="name" type="text" name="name" value="{{ old('name', $menu->name) }}" required>
            @error('name')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="slug">Slug</label>
            <input id="slug" type="text" name="slug" value="{{ old('slug', $menu->slug) }}" required>
            @error('slug')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="description">Deskripsi</label>
            <textarea id="description" name="description">{{ old('description', $menu->description) }}</textarea>
            @error('description')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="price">Harga</label>
            <input id="price" type="number" name="price" value="{{ old('price', $menu->price) }}" min="0" step="1" required>
            @error('price')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="image">Gambar</label>
            @if ($menu->image)
                <img class="thumb" src="{{ asset('storage/'.str_replace('public/', '', $menu->image)) }}" alt="{{ $menu->name }}">
            @endif
            <input id="image" type="file" name="image" accept="image/*">
            <div class="help">Biarkan kosong jika tidak ingin mengganti gambar.</div>
            @error('image')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="sort_order">Urutan</label>
            <input id="sort_order" type="number" name="sort_order" value="{{ old('sort_order', $menu->sort_order) }}" min="0" required>
            @error('sort_order')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field field--check">
            <input id="is_available" type="checkbox" name="is_available" value="1" @checked(old('is_available', $menu->is_available))>
            <label for="is_available">Tersedia</label>
        </div>

        <div class="field field--check">
            <input id="is_featured" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $menu->is_featured))>
            <label for="is_featured">Menu Unggulan</label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--brand">Simpan Perubahan</button>
            <a class="btn btn--muted" href="{{ route('admin.menus.index') }}">Batal</a>
        </div>
    </form>
@endsection
