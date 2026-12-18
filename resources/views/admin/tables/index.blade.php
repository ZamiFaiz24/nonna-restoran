@extends('layouts.admin')

@section('title', 'Meja')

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
    .badge--info{background:#DBEAFE;color:#1E40AF}
    .mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.8rem;color:#57534E}
</style>
@endpush

@section('body')
    <div class="page-head">
        <div>
            <h1 class="page-title">Meja</h1>
            <p class="page-subtitle">Kelola meja dan QR token restoran.</p>
        </div>
        <a class="btn btn--brand" href="{{ route('admin.tables.create') }}">Tambah Meja</a>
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
                    <th>Nomor</th>
                    <th>Nama</th>
                    <th>Kapasitas</th>
                    <th>Status</th>
                    <th>QR Token</th>
                    <th>Aksi QR</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tables as $table)
                    <tr>
                        <td><strong>{{ $table->number }}</strong></td>
                        <td>{{ $table->name ?: '-' }}</td>
                        <td>{{ $table->capacity }} orang</td>
                        <td>
                            @if ($table->status === 'available')
                                <span class="badge badge--on">Tersedia</span>
                            @elseif ($table->status === 'occupied')
                                <span class="badge badge--warn">Terisi</span>
                            @else
                                <span class="badge badge--info">Reservasi</span>
                            @endif
                        </td>
                        <td>
                            @if ($table->qr_token)
                                <span class="mono" title="{{ $table->qr_token }}">{{ substr($table->qr_token, 0, 8) }}&hellip;</span>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td>
                            <a class="btn btn--brand btn--sm" href="{{ route('admin.tables.qr', $table) }}">Unduh QR</a>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="btn btn--muted btn--sm" href="{{ route('admin.tables.edit', $table) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.tables.destroy', $table) }}" onsubmit="return confirm('Hapus meja ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted">Belum ada meja.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
