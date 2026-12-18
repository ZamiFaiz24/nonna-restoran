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
    <style>
        .bill-page{display:flex;flex-direction:column;gap:1.35rem}
        .bill-head{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:1rem}
        .bill-head h1{margin:0;font-size:1.6rem;font-weight:800;letter-spacing:-.02em}
        .bill-head .page-sub{margin:.35rem 0 0;color:var(--muted);font-size:.88rem}
        .bill-date-chip{display:inline-flex;align-items:center;gap:.45rem;padding:.5rem .85rem;border:1px solid var(--line);border-radius:999px;background:#FFFFFF;color:var(--ink);font-size:.8rem;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap}
        .bill-date-chip svg{color:var(--muted)}
        .bill-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem}
        .bill-stat{display:flex;align-items:center;gap:.8rem;padding:1rem 1.05rem;border:1px solid var(--line);border-radius:14px;background:var(--surface)}
        .bill-stat__icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;width:42px;height:42px;border-radius:12px;background:var(--surface-muted);border:1px solid var(--line);color:var(--muted)}
        .bill-stat--warn .bill-stat__icon{background:#FFFBEB;border-color:#FDE68A;color:#92400E}
        .bill-stat--success .bill-stat__icon{background:#F0FDF4;border-color:#BBF7D0;color:#15803D}
        .bill-stat--brand .bill-stat__icon{background:var(--brand-soft);border-color:#F0D6C8;color:var(--brand)}
        .bill-stat--ink .bill-stat__icon{background:#F5F5F4;border-color:var(--line);color:var(--ink)}
        .bill-stat__label{margin:0;color:var(--muted);font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
        .bill-stat__value{margin:.22rem 0 0;font-size:1.35rem;font-weight:800;letter-spacing:-.02em;line-height:1.1}
        .bill-stat__note{margin:.2rem 0 0;color:var(--muted);font-size:.72rem}
        .bill-card{border:1px solid var(--line);border-radius:16px;background:var(--surface);overflow:hidden}
        .bill-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;padding:1rem 1.15rem;border-bottom:1px solid var(--line)}
        .bill-toolbar__left{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap}
        .bill-toolbar h2{margin:0;font-size:1rem;font-weight:800;letter-spacing:-.01em}
        .bill-count{padding:.15rem .5rem;border-radius:999px;background:var(--surface-muted);border:1px solid var(--line);color:var(--muted);font-size:.7rem;font-weight:800}
        .bill-search{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
        .bill-search input{min-width:230px;padding:.45rem .7rem;border:1px solid var(--line-strong);border-radius:999px;background:#FFFFFF;color:var(--ink);font:inherit;font-size:.78rem}
        .bill-search input:focus{outline:2px solid var(--brand-soft);outline-offset:1px;border-color:var(--brand)}
        .bill-filterbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.65rem;padding:.7rem 1.15rem;border-bottom:1px solid var(--line);background:#FDFBF8}
        .bill-tabs{display:flex;gap:.35rem;overflow-x:auto;scrollbar-width:none;padding-bottom:1px}
        .bill-tabs::-webkit-scrollbar{display:none}
        .bill-tab{display:inline-flex;align-items:center;gap:.35rem;padding:.4rem .8rem;border:1px solid var(--line-strong);border-radius:999px;background:#FFFFFF;color:var(--muted);font:inherit;font-size:.74rem;font-weight:700;white-space:nowrap;text-decoration:none;cursor:pointer;transition:background-color .15s ease,color .15s ease,border-color .15s ease}
        .bill-tab:hover{border-color:#D8CBBC;color:var(--ink);background:var(--surface-muted)}
        .bill-tab.is-active{border-color:var(--brand);background:var(--brand);color:#FFFFFF}
        .bill-tab span{font-size:.66rem;font-weight:800;opacity:.75}
        .bill-filter-note{color:var(--muted);font-size:.74rem;font-weight:600}
        .bill-table-wrap{max-height:min(62vh,760px);overflow:auto}
        .bill-table{width:100%;min-width:860px;border-collapse:separate;border-spacing:0}
        .bill-table th{position:sticky;top:0;z-index:1;padding:.7rem .9rem;background:#FBF8F4;color:var(--muted);font-size:.68rem;font-weight:800;letter-spacing:.06em;text-align:left;text-transform:uppercase;white-space:nowrap;border-bottom:1px solid var(--line)}
        .bill-table td{padding:.82rem .9rem;border-bottom:1px solid #F4F0EA;font-size:.86rem;vertical-align:middle}
        .bill-table tbody tr:last-child td{border-bottom:0}
        .bill-table tbody tr:hover{background:#FDFBF8}
        .bill-table .is-num{text-align:right;white-space:nowrap}
        .bill-table__main{display:flex;flex-direction:column;gap:.16rem}
        .bill-table__main strong{font-size:.92rem;line-height:1.2}
        .bill-table__main small{color:var(--muted);font-size:.74rem}
        .bill-table__sub{display:block;margin-top:.22rem;color:var(--muted);font-size:.72rem;line-height:1.35}
        .bill-table__sub--warn{color:#92400E}
        .bill-table__sub--success{color:#15803D;font-weight:700}
        .bill-status{display:inline-flex;align-items:center;gap:.34rem;padding:.26rem .62rem;border:1px solid transparent;border-radius:999px;font-size:.71rem;font-weight:800;white-space:nowrap}
        .bill-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;opacity:.9}
        .bill-status--warn{border-color:#FDE68A;background:#FEF3C7;color:#92400E}
        .bill-status--success{border-color:#BBF7D0;background:#DCFCE7;color:#15803D}
        .bill-status--danger{border-color:#FECACA;background:#FEE2E2;color:#991B1B}
        .bill-status--muted{border-color:var(--line);background:#F5F5F4;color:#57534E}
        .row-actions{display:flex;align-items:center;justify-content:flex-end;gap:.4rem;flex-wrap:wrap}
        .row-actions form{margin:0}
        .bill-page .btn{display:inline-flex;align-items:center;justify-content:center;gap:.3rem;padding:.42rem .8rem;border:1px solid transparent;border-radius:999px;font:inherit;font-size:.76rem;font-weight:800;line-height:1.2;white-space:nowrap;text-decoration:none;cursor:pointer;transition:background-color .15s ease,border-color .15s ease,color .15s ease,transform .15s ease}
        .bill-page .btn:active{transform:translateY(1px)}
        .bill-page .btn--brand{background:var(--brand);color:#FFFFFF;box-shadow:0 6px 14px rgba(194,65,12,.22)}
        .bill-page .btn--brand:hover{background:var(--brand-strong)}
        .bill-page .btn--success{background:var(--basil);color:#FFFFFF;box-shadow:0 6px 14px rgba(21,128,61,.2)}
        .bill-page .btn--success:hover{background:#166534}
        .bill-page .btn--ghost{border-color:var(--line-strong);background:#FFFFFF;color:var(--ink)}
        .bill-page .btn--ghost:hover{background:var(--surface-muted)}
        .bill-page .btn--danger{border-color:#FCA5A5;background:#FEF2F2;color:#991B1B}
        .bill-page .btn--danger:hover{background:#FEE2E2}
        .bill-page .btn--sm{padding:.34rem .64rem;font-size:.72rem}
        .bill-page .btn:focus-visible,.bill-tab:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
        .bill-empty{display:flex;flex-direction:column;align-items:center;gap:.35rem;padding:3.5rem 1.5rem;text-align:center;color:var(--muted)}
        .bill-empty__icon{display:flex;align-items:center;justify-content:center;width:64px;height:64px;margin-bottom:.4rem;border-radius:50%;background:var(--brand-soft);color:var(--brand)}
        .bill-empty strong{color:var(--ink);font-size:1.05rem}
        .bill-empty p{margin:0;max-width:46ch;font-size:.86rem;line-height:1.55}
        .bill-empty p strong{font-size:inherit}
        .bill-empty .btn{margin-top:.55rem}
        @media (max-width:1100px){.bill-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media (max-width:800px){.bill-table-wrap{max-height:none}.bill-toolbar{align-items:flex-start;flex-direction:column}.bill-search{width:100%}.bill-search input{flex:1;min-width:0}.row-actions{justify-content:flex-start}}
        @media (max-width:560px){.bill-stats{grid-template-columns:1fr}.bill-filterbar{align-items:flex-start;flex-direction:column}.bill-head{align-items:flex-start;flex-direction:column}}
    </style>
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
