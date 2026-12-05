@extends('layouts.base')

@section('title', 'Style Guide')

@section('body')
    <header class="bg-ink text-white">
        <div class="container py-4 py-lg-5">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div>
                    <p class="eyebrow mb-2">Design System</p>
                    <h1 class="display-5 text-white mb-2">Modern Trattoria</h1>
                    <p class="mb-0 text-white-50">Palet G3 · Fraunces + Heebo · Bootstrap 5</p>
                </div>
                <span class="badge-soft badge-soft--gold">v0.1 — Draft</span>
            </div>
        </div>
    </header>

    <div class="container py-4 py-lg-5">
        <div class="row g-4 g-lg-5">
            {{-- Sidebar --}}
            <aside class="col-lg-3">
                <nav class="card-soft p-3 position-sticky" style="top: 1.5rem;">
                    <p class="eyebrow-sans mb-2">Daftar</p>
                    <div class="nav flex-column nav-pills gap-1">
                        <a class="nav-link px-3 py-2" href="#warna">1. Warna</a>
                        <a class="nav-link px-3 py-2" href="#tipografi">2. Tipografi</a>
                        <a class="nav-link px-3 py-2" href="#tombol">3. Tombol</a>
                        <a class="nav-link px-3 py-2" href="#badge">4. Badge &amp; Status</a>
                        <a class="nav-link px-3 py-2" href="#form">5. Form</a>
                        <a class="nav-link px-3 py-2" href="#kartu">6. Kartu</a>
                        <a class="nav-link px-3 py-2" href="#spasi">7. Spasi &amp; Radius</a>
                        <a class="nav-link px-3 py-2" href="#aksesibilitas">8. Aksesibilitas</a>
                    </div>
                </nav>
            </aside>

            <div class="col-lg-9">
                {{-- 1. Warna --}}
                <section id="warna" class="mb-5">
                    <h2 class="h3 mb-1">1. Warna</h2>
                    <p class="text-soft mb-4">Netral hangat sebagai kanvas, terracotta untuk aksi, gold dan basil sebagai aksen.</p>

                    @php
                        $colors = [
                            ['Canvas', '#FAF7F2', 'Latar halaman', 'bg-canvas'],
                            ['Surface', '#FFFFFF', 'Kartu & panel', 'bg-white'],
                            ['Ink', '#1C1917', 'Heading, navbar, footer', 'bg-ink'],
                            ['Body', '#44403C', 'Teks isi', ''],
                            ['Muted', '#78716C', 'Caption, placeholder', ''],
                            ['Line', '#EADFD6', 'Border, divider', ''],
                            ['Brand', '#C2410C', 'Tombol utama, link', ''],
                            ['Brand hover', '#9A3412', 'Hover / active', ''],
                            ['Gold', '#CA8A04', 'Highlight, rating', ''],
                            ['Basil', '#15803D', 'Sukses, tersedia', ''],
                            ['Danger', '#B91C1C', 'Error, batal', ''],
                            ['Warning', '#B45309', 'Peringatan', ''],
                            ['Info', '#1D4ED8', 'Informasi', ''],
                        ];
                    @endphp

                    <div class="row g-3">
                        @foreach ($colors as [$name, $hex, $usage, $class])
                            <div class="col-6 col-md-4 col-xl-3">
                                <div class="swatch h-100">
                                    <div class="swatch__color {{ $class }}" style="background-color: {{ $hex }};"></div>
                                    <div class="swatch__meta">
                                        <div class="fw-semibold text-ink">{{ $name }}</div>
                                        <div class="swatch__hex">{{ $hex }}</div>
                                        <div class="text-soft mt-1">{{ $usage }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- 2. Tipografi --}}
                <section id="tipografi" class="mb-5">
                    <h2 class="h3 mb-1">2. Tipografi</h2>
                    <p class="text-soft mb-4">Fraunces untuk judul (karakter editorial), Heebo untuk isi, Pacifico hanya untuk label aksen.</p>

                    <div class="card-soft p-4">
                        <div class="specimen-row">
                            <p class="eyebrow-sans mb-2">Display / H1 — Fraunces 600</p>
                            <p class="display-4 mb-0">Pasta, pizza &amp; cerita di meja</p>
                        </div>
                        <div class="specimen-row">
                            <p class="eyebrow-sans mb-2">H2 — Fraunces 600</p>
                            <h2 class="mb-0">Menu favorit minggu ini</h2>
                        </div>
                        <div class="specimen-row">
                            <p class="eyebrow-sans mb-2">H3 — Fraunces 600</p>
                            <h3 class="mb-0">Bahan segar, resep keluarga</h3>
                        </div>
                        <div class="specimen-row">
                            <p class="eyebrow-sans mb-2">Body — Heebo 400 / 16px</p>
                            <p class="mb-0">Kami memasak dengan bahan musiman dan resep yang diwariskan antar generasi. Setiap piring dibuat saat dipesan, bukan disiapkan sebelumnya.</p>
                        </div>
                        <div class="specimen-row">
                            <p class="eyebrow-sans mb-2">Small / Muted — Heebo 400 / 14px</p>
                            <p class="text-soft small mb-0">Harga belum termasuk pajak 10% dan service 5%.</p>
                        </div>
                        <div class="specimen-row">
                            <p class="eyebrow-sans mb-2">Accent — Pacifico</p>
                            <p class="eyebrow mb-0">Benvenuti a tavola</p>
                        </div>
                    </div>
                </section>

                {{-- 3. Tombol --}}
                <section id="tombol" class="mb-5">
                    <h2 class="h3 mb-1">3. Tombol</h2>
                    <p class="text-soft mb-4">Satu CTA utama per layar. Tombol brand memakai teks putih (kontras 5,2:1).</p>

                    <div class="card-soft p-4">
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <button class="btn btn-brand">Pesan Sekarang</button>
                            <button class="btn btn-ink">Lihat Menu</button>
                            <button class="btn btn-outline-ink">Booking Meja</button>
                            <button class="btn btn-gold">Tambah</button>
                            <button class="btn btn-outline-danger">Batalkan</button>
                            <button class="btn btn-brand" disabled>Nonaktif</button>
                            <button class="btn btn-brand" disabled>
                                <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memproses…
                            </button>
                        </div>

                        <p class="eyebrow-sans mb-2">Ukuran</p>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                            <button class="btn btn-brand btn-lg">Besar</button>
                            <button class="btn btn-brand">Normal</button>
                            <button class="btn btn-brand btn-sm">Kecil</button>
                        </div>

                        <p class="eyebrow-sans mb-2">Full width (mobile)</p>
                        <button class="btn btn-brand w-100">Kirim Pesanan</button>
                    </div>
                </section>

                {{-- 4. Badge --}}
                <section id="badge" class="mb-5">
                    <h2 class="h3 mb-1">4. Badge &amp; Status</h2>
                    <p class="text-soft mb-4">Status tidak boleh hanya dibedakan lewat warna — selalu ada teks.</p>

                    <div class="card-soft p-4">
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="badge-soft badge-soft--neutral">Menunggu</span>
                            <span class="badge-soft badge-soft--brand">Dikonfirmasi</span>
                            <span class="badge-soft badge-soft--gold">Diproses</span>
                            <span class="badge-soft badge-soft--basil">Siap</span>
                            <span class="badge-soft badge-soft--neutral">Selesai</span>
                            <span class="badge-soft badge-soft--danger">Dibatalkan</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge-soft badge-soft--basil"><i class="bi bi-check-circle"></i> Lunas</span>
                            <span class="badge-soft badge-soft--neutral"><i class="bi bi-clock"></i> Belum dibayar</span>
                            <span class="badge-soft badge-soft--gold"><i class="bi bi-star-fill"></i> Favorit</span>
                            <span class="badge-soft badge-soft--danger"><i class="bi bi-x-circle"></i> Habis</span>
                        </div>
                    </div>
                </section>

                {{-- 5. Form --}}
                <section id="form" class="mb-5">
                    <h2 class="h3 mb-1">5. Form</h2>
                    <p class="text-soft mb-4">Label selalu terlihat, pesan error di bawah field, target sentuh ≥ 44px.</p>

                    <div class="card-soft p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="sg-nama" class="form-label">Nama</label>
                                <input id="sg-nama" type="text" class="form-control" placeholder="Nama tamu">
                                <div class="form-text">Boleh dikosongkan, akan tercatat sebagai "Tamu".</div>
                            </div>
                            <div class="col-md-6">
                                <label for="sg-telp" class="form-label">Telepon</label>
                                <input id="sg-telp" type="tel" class="form-control is-invalid" value="0812">
                                <div class="invalid-feedback">Nomor telepon minimal 8 digit.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="sg-tanggal" class="form-label">Tanggal booking</label>
                                <input id="sg-tanggal" type="date" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label for="sg-jam" class="form-label">Jam</label>
                                <select id="sg-jam" class="form-select">
                                    <option>18:00</option>
                                    <option>18:30</option>
                                    <option>19:00</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="sg-catatan" class="form-label">Catatan</label>
                                <textarea id="sg-catatan" class="form-control" rows="3" placeholder="Contoh: tanpa bawang, meja dekat jendela"></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="sg-setuju" checked>
                                    <label class="form-check-label" for="sg-setuju">Saya setuju dengan ketentuan reservasi</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 6. Kartu --}}
                <section id="kartu" class="mb-5">
                    <h2 class="h3 mb-1">6. Kartu</h2>
                    <p class="text-soft mb-4">Kartu menu, kartu statistik, dan kartu ringkasan pesanan.</p>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <article class="card-soft card-hover h-100 overflow-hidden">
                                <img src="{{ asset('img/card-pizza-margherita.webp') }}" class="w-100" style="height: 190px; object-fit: cover;" alt="Pizza Margherita" loading="lazy" decoding="async">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <h3 class="h5 mb-0">Pizza Margherita</h3>
                                        <span class="badge-soft badge-soft--basil">Tersedia</span>
                                    </div>
                                    <p class="text-soft small mb-3">Tomat, mozzarella, basil, dan minyak zaitun.</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold text-ink">Rp 85.000</span>
                                        <button class="btn btn-brand btn-sm">Tambah</button>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex flex-column gap-4 h-100">
                                <div class="card-soft p-4">
                                    <p class="eyebrow-sans mb-2">Pesanan hari ini</p>
                                    <div class="d-flex align-items-end gap-2">
                                        <span class="display-5 font-display text-ink lh-1">24</span>
                                        <span class="badge-soft badge-soft--basil mb-2">+12%</span>
                                    </div>
                                    <p class="text-soft small mb-0 mt-2">14 selesai · 6 diproses · 4 menunggu</p>
                                </div>

                                <div class="card-soft p-4">
                                    <p class="eyebrow-sans mb-3">Ringkasan pesanan</p>
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="text-soft">Subtotal</span>
                                        <span class="text-ink">Rp 170.000</span>
                                    </div>
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="text-soft">Pajak 10%</span>
                                        <span class="text-ink">Rp 17.000</span>
                                    </div>
                                    <div class="d-flex justify-content-between small mb-2">
                                        <span class="text-soft">Service 5%</span>
                                        <span class="text-ink">Rp 8.500</span>
                                    </div>
                                    <hr class="border-soft">
                                    <div class="d-flex justify-content-between fw-semibold">
                                        <span class="text-ink">Total</span>
                                        <span class="text-ink">Rp 195.500</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 7. Spasi --}}
                <section id="spasi" class="mb-5">
                    <h2 class="h3 mb-1">7. Spasi &amp; Radius</h2>
                    <p class="text-soft mb-4">Skala kelipatan 4px. Radius: 6 / 12 / 20 px.</p>

                    <div class="card-soft p-4">
                        <div class="d-flex flex-wrap align-items-end gap-4 mb-4">
                            @foreach ([4, 8, 12, 16, 24, 32, 48, 64] as $space)
                                <div class="text-center">
                                    <div class="bg-ink rounded-1" style="width: {{ $space }}px; height: {{ $space }}px;"></div>
                                    <div class="swatch__hex mt-2">{{ $space }}</div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex flex-wrap gap-3">
                            <div class="bg-surface border border-soft text-center p-4" style="border-radius: 6px; min-width: 120px;">Radius 6</div>
                            <div class="bg-surface border border-soft text-center p-4" style="border-radius: 12px; min-width: 120px;">Radius 12</div>
                            <div class="bg-surface border border-soft text-center p-4" style="border-radius: 20px; min-width: 120px;">Radius 20</div>
                        </div>
                    </div>
                </section>

                {{-- 8. Aksesibilitas --}}
                <section id="aksesibilitas" class="mb-5">
                    <h2 class="h3 mb-1">8. Aksesibilitas</h2>
                    <p class="text-soft mb-4">Kombinasi teks-latar yang dipakai di UI dan rasio kontrasnya.</p>

                    <div class="card-soft p-0 overflow-hidden">
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Teks</th>
                                        <th>Latar</th>
                                        <th class="text-end pe-4">Kontras</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="ps-4">Putih #FFFFFF</td>
                                        <td>Brand #C2410C</td>
                                        <td class="text-end pe-4"><span class="badge-soft badge-soft--basil">5,2:1</span></td>
                                    </tr>
                                    <tr>
                                        <td class="ps-4">Ink #1C1917</td>
                                        <td>Canvas #FAF7F2</td>
                                        <td class="text-end pe-4"><span class="badge-soft badge-soft--basil">16,4:1</span></td>
                                    </tr>
                                    <tr>
                                        <td class="ps-4">Muted #78716C</td>
                                        <td>Canvas #FAF7F2</td>
                                        <td class="text-end pe-4"><span class="badge-soft badge-soft--basil">4,7:1</span></td>
                                    </tr>
                                    <tr>
                                        <td class="ps-4">Brand #C2410C</td>
                                        <td>Canvas #FAF7F2</td>
                                        <td class="text-end pe-4"><span class="badge-soft badge-soft--basil">4,9:1</span></td>
                                    </tr>
                                    <tr>
                                        <td class="ps-4">Gold #CA8A04</td>
                                        <td>Ink #1C1917</td>
                                        <td class="text-end pe-4"><span class="badge-soft badge-soft--basil">6,1:1</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-soft p-4 mt-4">
                        <p class="eyebrow-sans mb-2">Aturan</p>
                        <ul class="mb-0 small text-soft">
                            <li>Jangan memakai putih di atas brand kecuali ukuran ≥ 18,66px bold (large text).</li>
                            <li>Status selalu disertai teks/ikon, bukan hanya warna.</li>
                            <li>Target sentuh minimal 44×44px, jarak antar tombol minimal 8px.</li>
                            <li>Fokus keyboard terlihat: outline brand 2px.</li>
                        </ul>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
