@extends('layouts.admin')

@section('title', 'Panel Kasir')

@push('head')
    <style>
        .kasir-page{--canvas:#FAF7F2;--brand:#C2410C;--ink:#1C1917;--muted:#78716C;--line:#E7E5E4;background:var(--canvas);color:var(--ink);min-height:100%;padding:1.5rem}
        .kasir-header{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;margin-bottom:1.25rem}
        .kasir-header h1{font-size:1.5rem;margin:0 0 .25rem}
        .kasir-header p{color:var(--muted);margin:0}
        .kasir-card{background:#fff;border:1px solid rgba(28,25,23,.08);border-radius:1rem;box-shadow:0 10px 30px rgba(28,25,23,.05);overflow:hidden}
        .kasir-table{width:100%;border-collapse:collapse;font-size:.9rem}
        .kasir-table th{background:#F5F1EA;color:var(--muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;text-align:left;padding:.85rem 1rem;white-space:nowrap}
        .kasir-table td{padding:.9rem 1rem;border-top:1px solid var(--line);vertical-align:middle}
        .kasir-order-number{font-weight:700}
        .kasir-order-meta{display:block;color:var(--muted);font-size:.78rem;margin-top:.15rem}
        .kasir-badge{display:inline-block;padding:.25rem .6rem;border-radius:999px;font-size:.72rem;font-weight:700;white-space:nowrap}
        .kasir-badge--warn{background:#FEF3C7;color:#92400E}
        .kasir-badge--info{background:#DBEAFE;color:#1E40AF}
        .kasir-badge--success{background:#DCFCE7;color:#166534}
        .kasir-badge--danger{background:#FEE2E2;color:#991B1B}
        .kasir-actions{display:flex;flex-wrap:wrap;gap:.4rem;justify-content:flex-end}
        .kasir-actions form{margin:0}
        .kasir-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid transparent;border-radius:.5rem;padding:.4rem .7rem;font-size:.78rem;font-weight:700;line-height:1.2;cursor:pointer;background:#fff;color:var(--ink)}
        .kasir-btn--brand{background:var(--brand);color:#fff}
        .kasir-btn--brand:hover{background:#9A3412;color:#fff}
        .kasir-btn--outline{border-color:var(--line);color:var(--ink)}
        .kasir-btn--outline:hover{background:#F5F1EA}
        .kasir-btn--danger{border-color:#FCA5A5;background:#FEF2F2;color:#991B1B}
        .kasir-btn--danger:hover{background:#FEE2E2}
        .kasir-btn--success{background:#166534;color:#fff}
        .kasir-btn--success:hover{background:#14532D;color:#fff}
        .kasir-btn:disabled{opacity:.55;cursor:not-allowed}
        .kasir-hint{font-size:.75rem;color:var(--muted);white-space:nowrap}
        .kasir-empty{padding:3rem 1rem;text-align:center;color:var(--muted)}
        .kasir-empty strong{display:block;color:var(--ink);margin-bottom:.25rem}
        @media (max-width:767.98px){.kasir-page{padding:1rem}.kasir-header{align-items:flex-start;flex-direction:column}.kasir-table th,.kasir-table td{padding:.75rem}.kasir-actions{justify-content:flex-start}}
    </style>
@endpush

@section('content')
    <div class="kasir-page">
        <div class="kasir-header">
            <div>
                <h1>Panel Kasir</h1>
                <p>Kelola pesanan aktif, konfirmasi, pembayaran, dan penyelesaian.</p>
            </div>
        </div>

        <div class="kasir-card">
            @if ($orders->isEmpty())
                <div class="kasir-empty">
                    <strong>Belum ada pesanan</strong>
                    Pesanan baru akan muncul di sini.
                </div>
            @else
                <div class="table-responsive">
                    <table class="kasir-table">
                        <thead>
                            <tr>
                                <th>Pesanan</th>
                                <th>Meja</th>
                                <th>Nama</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Pembayaran</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php
                                    $statusLabel = match ($order->status) {
                                        'pending' => 'Menunggu',
                                        'confirmed' => 'Dikonfirmasi',
                                        'preparing' => 'Diproses',
                                        'ready' => 'Siap',
                                        'completed' => 'Selesai',
                                        'cancelled' => 'Dibatalkan',
                                        default => ucfirst($order->status),
                                    };

                                    $statusClass = match ($order->status) {
                                        'pending' => 'kasir-badge--warn',
                                        'confirmed', 'preparing' => 'kasir-badge--info',
                                        'ready', 'completed' => 'kasir-badge--success',
                                        'cancelled' => 'kasir-badge--danger',
                                        default => 'kasir-badge--info',
                                    };

                                    $paymentLabel = match ($order->payment_status) {
                                        'paid' => 'Lunas',
                                        'refunded' => 'Dikembalikan',
                                        default => 'Belum Dibayar',
                                    };

                                    $paymentClass = match ($order->payment_status) {
                                        'paid' => 'kasir-badge--success',
                                        'refunded' => 'kasir-badge--info',
                                        default => 'kasir-badge--warn',
                                    };
                                @endphp

                                <tr>
                                    <td>
                                        <span class="kasir-order-number">{{ $order->number }}</span>
                                        <span class="kasir-order-meta">
                                            {{ $order->items->sum('quantity') }} item &middot;
                                            {{ $order->created_at?->format('d M Y H:i') }}
                                        </span>
                                    </td>
                                    <td>{{ $order->table?->number ?? '-' }}</td>
                                    <td>{{ $order->customer_name ?: '-' }}</td>
                                    <td>Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                    <td><span class="kasir-badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                    <td><span class="kasir-badge {{ $paymentClass }}">{{ $paymentLabel }}</span></td>
                                    <td>
                                        <div class="kasir-actions">
                                            @switch($order->status)
                                                @case('pending')
                                                    <form method="POST" action="{{ route('kasir.order.confirm', $order) }}">
                                                        @csrf
                                                        @method('POST')
                                                        <button type="submit" class="kasir-btn kasir-btn--brand">Konfirmasi</button>
                                                    </form>

                                                    <form method="POST" action="{{ route('kasir.order.cancel', $order) }}"
                                                        onsubmit="return confirm('Batalkan pesanan ini? Tindakan ini tidak dapat diurungkan.');">
                                                        @csrf
                                                        @method('POST')
                                                        <input type="hidden" name="cancel_reason" value="Dibatalkan oleh kasir">
                                                        <button type="submit" class="kasir-btn kasir-btn--danger">Batalkan</button>
                                                    </form>
                                                    @break

                                                @case('confirmed')
                                                    @if ($order->canBePaid())
                                                        <form method="POST" action="{{ route('kasir.order.pay', $order) }}">
                                                            @csrf
                                                            @method('POST')
                                                            <button type="submit" class="kasir-btn kasir-btn--success">Bayar</button>
                                                        </form>
                                                    @endif

                                                    <form method="POST" action="{{ route('kasir.order.cancel', $order) }}"
                                                        onsubmit="return confirm('Batalkan pesanan ini? Tindakan ini tidak dapat diurungkan.');">
                                                        @csrf
                                                        @method('POST')
                                                        <input type="hidden" name="cancel_reason" value="Dibatalkan oleh kasir">
                                                        <button type="submit" class="kasir-btn kasir-btn--danger">Batalkan</button>
                                                    </form>
                                                    @break

                                                @case('preparing')
                                                    @if ($order->canBePaid())
                                                        <form method="POST" action="{{ route('kasir.order.pay', $order) }}">
                                                            @csrf
                                                            @method('POST')
                                                            <button type="submit" class="kasir-btn kasir-btn--success">Bayar</button>
                                                        </form>
                                                    @endif
                                                    @break

                                                @case('ready')
                                                    @if ($order->canBeCompleted())
                                                        <form method="POST" action="{{ route('kasir.order.complete', $order) }}">
                                                            @csrf
                                                            @method('POST')
                                                            <button type="submit" class="kasir-btn kasir-btn--success">Selesaikan</button>
                                                        </form>
                                                    @else
                                                        <span class="kasir-hint">Menunggu pembayaran</span>
                                                    @endif
                                                    @break

                                                @default
                                                    <span class="kasir-hint">-</span>
                                            @endswitch
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
