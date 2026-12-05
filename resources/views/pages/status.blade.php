@extends('layouts.base')

@section('title', 'Status Pesanan')
@section('description', 'Pantau status pesanan yang dikirim dari meja.')

@section('body')
    @include('partials.site-navbar')

    <main>
        @include('partials.page-head', [
            'eyebrow' => 'Status pesanan',
            'title' => 'Pesanan #' . $order['code'],
            'lead' => 'Dikirim pukul 19.24 dari ' . $order['table'] . '. Status diperbarui oleh kasir dan dapur.',
            'crumbs' => ['Status pesanan' => null],
            'meta' => '<span><i class="bi bi-shop me-1"></i>' . $order['table'] . '</span>
                <span><i class="bi bi-bag me-1"></i>' . $order['item_count'] . ' item</span>
                <span><i class="bi bi-cash-coin me-1"></i>Rp ' . number_format($order['total'], 0, ',', '.') . '</span>
                <span class="badge-soft badge-soft--gold"><i class="bi bi-fire"></i> Sedang dimasak</span>',
        ])

        <section class="section pt-0">
            <div class="container">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-7">
                        <div class="card-soft">
                            <div class="card-body p-4 p-lg-5">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                                    <h2 class="h5 mb-0">Perjalanan pesanan</h2>
                                    <span class="text-soft small"><i class="bi bi-clock me-1"></i>Estimasi siap
                                        19.45</span>
                                </div>

                                <ol class="timeline">
                                    <li class="is-done">
                                        <span class="timeline-dot"><i class="bi bi-check-lg"></i></span>
                                        <div class="d-flex flex-wrap justify-content-between gap-1">
                                            <h3>Pesanan diterima</h3>
                                            <time>19.24</time>
                                        </div>
                                        <p>Pesanan masuk ke kasir dari {{ $order['table'] }}.</p>
                                    </li>
                                    <li class="is-done">
                                        <span class="timeline-dot"><i class="bi bi-check-lg"></i></span>
                                        <div class="d-flex flex-wrap justify-content-between gap-1">
                                            <h3>Dikonfirmasi kasir</h3>
                                            <time>19.25</time>
                                        </div>
                                        <p>Pesanan diteruskan ke dapur.</p>
                                    </li>
                                    <li class="is-active">
                                        <span class="timeline-dot"><i class="bi bi-fire"></i></span>
                                        <div class="d-flex flex-wrap justify-content-between gap-1">
                                            <h3>Sedang dimasak</h3>
                                            <time>19.31</time>
                                        </div>
                                        <p>Dapur sedang menyiapkan pesananmu. Pasta dimasak terakhir agar tetap al dente.</p>
                                    </li>
                                    <li>
                                        <span class="timeline-dot"></span>
                                        <div class="d-flex flex-wrap justify-content-between gap-1">
                                            <h3>Disajikan</h3>
                                            <time>± 19.45</time>
                                        </div>
                                        <p>Pesanan diantar ke meja oleh pelayan.</p>
                                    </li>
                                    <li>
                                        <span class="timeline-dot"></span>
                                        <div class="d-flex flex-wrap justify-content-between gap-1">
                                            <h3>Selesai &amp; bayar</h3>
                                            <time>—</time>
                                        </div>
                                        <p>Pembayaran dilakukan di kasir, tunai atau kartu.</p>
                                    </li>
                                </ol>

                                <div class="d-flex flex-column flex-sm-row gap-2 mt-2">
                                    <a class="btn btn-outline-ink px-4" href="tel:+62215550123">
                                        <i class="bi bi-bell me-1"></i>Panggil kasir
                                    </a>
                                    <a class="btn btn-brand px-4" href="{{ route('menu') }}">Tambah pesanan</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <aside class="summary-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h5 mb-0">Ringkasan</h2>
                                <span class="badge-soft badge-soft--gold">Belum dibayar</span>
                            </div>

                            <ul class="summary-list">
                                @foreach ($order['items'] as $item)
                                    <li>
                                        <span class="text-soft">{{ $item['name'] }} × {{ $item['qty'] }}</span>
                                        <span>Rp {{ number_format($item['line_total'], 0, ',', '.') }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <hr class="my-3 border-soft">

                            <ul class="summary-list">
                                <li>
                                    <span class="text-soft">Subtotal</span>
                                    <span>Rp {{ number_format($order['subtotal'], 0, ',', '.') }}</span>
                                </li>
                                <li>
                                    <span class="text-soft">Pajak 10%</span>
                                    <span>Rp {{ number_format($order['tax'], 0, ',', '.') }}</span>
                                </li>
                                <li>
                                    <span class="text-soft">Service 5%</span>
                                    <span>Rp {{ number_format($order['service'], 0, ',', '.') }}</span>
                                </li>
                            </ul>

                            <div class="summary-total d-flex justify-content-between">
                                <span>Total</span>
                                <span>Rp {{ number_format($order['total'], 0, ',', '.') }}</span>
                            </div>

                            <p class="form-text mt-3 mb-0">
                                <i class="bi bi-info-circle me-1"></i>Bayar di kasir setelah pesanan selesai.
                                Halaman ini akan diperbarui otomatis saat alur pesanan aktif.
                            </p>
                        </aside>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.site-footer')
@endsection
