@extends('layouts.admin')

@section('title', 'Menu')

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
    .badge{display:inline-block;padding:.2rem .55rem;border-radius:999px;font-size:.75rem;font-weight:600}
    .badge--on{background:#DCFCE7;color:#166534}
    .badge--off{background:#FEE2E2;color:#991B1B}
    .badge--warn{background:#FEF3C7;color:#92400E}
    .thumb{width:48px;height:48px;object-fit:cover;border-radius:.5rem;border:1px solid #E7E5E4}
    .menu-cell{display:flex;align-items:center;gap:.65rem}
</style>
@endpush

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Menu</h1>
            <p class="page-subtitle">Kelola daftar menu restoran.</p>
        </div>
        <a class="btn btn--brand" href="{{ route('admin.menus.create') }}">Tambah Menu</a>
    </div>

    @if (session('success'))
        <div class="alert alert--success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert--error">{{ session('error') }}</div>
    @endif

    <div class="panel">
        <table class="table">
            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menus as $menu)
                    <tr>
                        <td>
                            <div class="menu-cell">
                                @if ($menu->image)
                                    <img class="thumb" src="{{ asset('storage/'.str_replace('public/', '', $menu->image)) }}" alt="{{ $menu->name }}">
                                @endif
                                <div>
                                    <strong>{{ $menu->name }}</strong>
                                    @if ($menu->is_featured)
                                        <span class="badge badge--warn">Unggulan</span>
                                    @endif
                                    @if ($menu->description)
                                        <div class="muted">{{ \Illuminate\Support\Str::limit($menu->description, 60) }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>{{ $menu->category?->name ?? '-' }}</td>
                        <td>Rp {{ number_format($menu->price, 0, ',', '.') }}</td>
                        <td>
                            @if ($menu->is_available)
                                <span class="badge badge--on">Tersedia</span>
                            @else
                                <span class="badge badge--off">Tidak Tersedia</span>
                            @endif
                        </td>
                        <td>
                            <div class="actions">
                                <a class="btn btn--muted btn--sm" href="{{ route('admin.menus.edit', $menu) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.menus.destroy', $menu) }}" onsubmit="return confirm('Hapus menu ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="muted">Belum ada menu.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
