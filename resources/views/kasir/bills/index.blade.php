@extends('layouts.admin')

@section('title', 'Tagihan Meja')

@php
    $statusLabels = [
        'requested' => 'Menunggu Pembayaran',
        'paid' => 'Lunas',
        'void' => 'Dibatalkan',
    ];

    $statusClasses = [
        'requested' => 'bill-status--warn',
        'paid' => 'bill-status--success',
        'void' => 'bill-status--danger',
    ];

    $methodLabels = [
        'cash' => 'Tunai',
        'card' => 'Kartu',
        'qris' => 'QRIS',
        'gateway' => 'Gateway',
    ];
@endphp

@push('head')
    @vite('resources/css/kasir-bills-index.css')
@endpush

@section('body')
    <div class="bill-page">
        <header class="bill-head">
            <div>
                <p class="eyebrow">Front of House</p>
                <h1>Tagihan Meja</h1>
                <p class="page-sub">Satu tagihan untuk semua pesanan dalam sesi meja yang sama.</p>
            </div>

            <span class="bill-date-chip">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                    <path d="M8 3v4M16 3v4M3 10h18"/>
                </svg>
                <span data-bill-clock>{{ now()->format('d M Y H:i') }}</span>
            </span>
        </header>

        <section class="bill-stats" aria-label="Ringkasan tagihan">
            <article class="bill-stat bill-stat--warn">
                <span class="bill-stat__icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
                <div>
                    <p class="bill-stat__label">Menunggu Pembayaran</p>
                    <p class="bill-stat__value">{{ number_format($stats['requested'], 0, ',', '.') }}</p>
                    <p class="bill-stat__note">Tagihan aktif</p>
                </div>
            </article>

            <article class="bill-stat bill-stat--success">
                <span class="bill-stat__icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                </span>
                <div>
                    <p class="bill-stat__label">Lunas, Belum Ditutup</p>
                    <p class="bill-stat__value">{{ number_format($stats['paid'], 0, ',', '.') }}</p>
                    <p class="bill-stat__note">Meja masih aktif</p>
                </div>
            </article>

            <article class="bill-stat bill-stat--brand">
                <span class="bill-stat__icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                </span>
                <div>
                    <p class="bill-stat__label">Siap Ditutup</p>
                    <p class="bill-stat__value">{{ number_format($stats['ready_to_close'], 0, ',', '.') }}</p>
                    <p class="bill-stat__note">Semua pesanan siap</p>
                </div>
            </article>

            <article class="bill-stat bill-stat--ink">
                <span class="bill-stat__icon" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
                        <path d="M3 10h18M7 15h4"/>
                    </svg>
                </span>
                <div>
                    <p class="bill-stat__label">Total Tagihan Berjalan</p>
                    <p class="bill-stat__value">Rp {{ number_format($stats['outstanding'], 0, ',', '.') }}</p>
                    <p class="bill-stat__note">Belum dibayar</p>
                </div>
            </article>
        </section>

        <section class="bill-card" aria-label="Daftar tagihan meja">
            <div class="bill-toolbar">
                <div class="bill-toolbar__left">
                    <h2>Daftar Tagihan</h2>
                    <span class="bill-count">
                        @if ($activeStatus === 'all' && $search === '')
                            {{ $allBills->count() }} tagihan
                        @else
                            {{ $bills->count() }} dari {{ $allBills->count() }}
                        @endif
                    </span>
                </div>

                <form class="bill-search" method="GET" action="{{ route('kasir.bills.index') }}">
                    @if ($activeStatus !== 'all')
                        <input type="hidden" name="status" value="{{ $activeStatus }}">
                    @endif
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nomor atau nama meja" aria-label="Cari meja">
                    <button type="submit" class="btn btn--ghost">Cari</button>
                    @if ($activeStatus !== 'all' || $search !== '')
                        <a href="{{ route('kasir.bills.index') }}" class="btn btn--ghost">Reset</a>
                    @endif
                </form>
            </div>

            <div class="bill-filterbar">
                <div class="bill-tabs" role="group" aria-label="Filter status tagihan">
                    @foreach ([
                        'all' => 'Semua',
                        'requested' => 'Menunggu Pembayaran',
                        'paid' => 'Lunas',
                    ] as $filterKey => $filterLabel)
                        @php
                            $tabQuery = [];

                            if ($filterKey !== 'all') {
                                $tabQuery['status'] = $filterKey;
                            }

                            if ($search !== '') {
                                $tabQuery['q'] = $search;
                            }
                        @endphp
                        <a href="{{ route('kasir.bills.index', $tabQuery) }}"
                           class="bill-tab {{ $activeStatus === $filterKey ? 'is-active' : '' }}">
                            {{ $filterLabel }}
                            <span>{{ $filterCounts[$filterKey] }}</span>
                        </a>
                    @endforeach
                </div>

                @if ($search !== '')
                    <span class="bill-filter-note">Pencarian: &ldquo;{{ $search }}&rdquo;</span>
                @endif
            </div>

            @if ($bills->isEmpty())
                <div class="bill-empty">
                    <span class="bill-empty__icon" aria-hidden="true">
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2h12a1 1 0 0 1 1 1v18l-3-2-2 2-2-2-2 2-3-2V3a1 1 0 0 1 1-1Z"/>
                            <path d="M9 7h6M9 11h6M9 15h4"/>
                        </svg>
                    </span>

                    @if ($allBills->isEmpty())
                        <strong>Belum ada tagihan meja</strong>
                        <p>
                            Tagihan akan muncul setelah tamu menekan <strong>Minta Tagihan</strong> pada halaman status pesanan.
                            Setelah itu seluruh pesanan dalam sesi meja digabung menjadi satu tagihan.
                        </p>
                        <a href="{{ route('kasir.index') }}" class="btn btn--brand">Buka Daftar Pesanan</a>
                    @else
                        <strong>Tidak ada tagihan pada filter ini</strong>
                        <p>Coba pilih status lain atau bersihkan kata kunci pencarian.</p>
                        <a href="{{ route('kasir.bills.index') }}" class="btn btn--ghost">Tampilkan semua tagihan</a>
                    @endif
                </div>
            @else
                <div class="bill-table-wrap">
                    <table class="bill-table">
                        <thead>
                            <tr>
                                <th scope="col">Meja</th>
                                <th scope="col">Waktu</th>
                                <th scope="col">Pesanan</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="is-num">Total</th>
                                <th scope="col" class="is-num">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bills as $bill)
                                @php
                                    $table = $bill->tableSession?->table;
                                    $session = $bill->tableSession;
                                    $status = $bill->status;
                                    $unreadyCount = $session?->orders
                                        ?->whereNotIn('status', ['ready', 'completed', 'cancelled'])
                                        ->count() ?? 0;
                                    $itemCount = $bill->orders->sum(fn ($order): int => $order->items->sum('quantity'));
                                    $paymentMethods = $bill->payments->pluck('method')->unique()->values();
                                    $paymentSummary = $paymentMethods->isEmpty()
                                        ? null
                                        : ($paymentMethods->count() > 1
                                            ? 'Split '.$paymentMethods->count().' metode'
                                            : ($methodLabels[$paymentMethods->first()] ?? ucfirst((string) $paymentMethods->first())));
                                @endphp
                                <tr>
                                    <td>
                                        <div class="bill-table__main">
                                            <strong>Meja {{ $table?->number ?? '-' }}</strong>
                                            <small>{{ $table?->name ?: 'Tanpa nama' }}</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="bill-table__main">
                                            <strong>{{ $bill->requested_at?->format('H:i') ?? '-' }}</strong>
                                            <small>
                                                {{ $bill->requested_at?->format('d M Y') ?? '-' }}
                                                &middot; dibuka {{ $session?->opened_at?->format('d M H:i') ?? '-' }}
                                            </small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="bill-table__main">
                                            <strong>{{ $bill->orders->count() }} pesanan</strong>
                                            <small>{{ $itemCount }} item</small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="bill-status {{ $statusClasses[$status] ?? 'bill-status--muted' }}">
                                            {{ $statusLabels[$status] ?? $status }}
                                        </span>

                                        @if ($bill->isPaid() && $paymentSummary !== null)
                                            <span class="bill-table__sub">
                                                {{ $paymentSummary }}
                                                @if ($bill->paid_at)
                                                    &middot; {{ $bill->paid_at->format('H:i') }}
                                                @endif
                                            </span>
                                        @endif

                                        @if ($unreadyCount > 0)
                                            <span class="bill-table__sub bill-table__sub--warn">
                                                {{ $unreadyCount }} pesanan masih diproses
                                            </span>
                                        @elseif ($bill->isPaid())
                                            <span class="bill-table__sub bill-table__sub--success">Siap ditutup</span>
                                        @else
                                            <span class="bill-table__sub">Siap dibayar</span>
                                        @endif
                                    </td>
                                    <td class="is-num">
                                        <strong>Rp {{ number_format($bill->total, 0, ',', '.') }}</strong>
                                    </td>
                                    <td class="is-num">
                                        <div class="row-actions">
                                            <a href="{{ route('kasir.bills.show', $bill) }}"
                                               class="btn {{ $bill->isRequested() ? 'btn--brand' : 'btn--ghost' }}">
                                                {{ $bill->isRequested() ? 'Bayar' : 'Lihat' }}
                                            </a>

                                            @if ($bill->isPaid() && $unreadyCount === 0)
                                                <form method="POST" action="{{ route('kasir.bills.close', $bill) }}"
                                                      onsubmit="return confirm('Tutup meja {{ $table?->number ?? '' }}? Semua pesanan siap akan ditandai selesai.');">
                                                    @csrf
                                                    <button type="submit" class="btn btn--success btn--sm">Tutup</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var clock = document.querySelector('[data-bill-clock]');

            var renderClock = function () {
                if (!clock) {
                    return;
                }

                clock.textContent = new Intl.DateTimeFormat('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                }).format(new Date());
            };

            renderClock();
            window.setInterval(renderClock, 30000);
        })();
    </script>
@endpush
