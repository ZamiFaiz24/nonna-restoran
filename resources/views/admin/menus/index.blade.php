@extends('layouts.admin')

@section('title', 'Menu')
@section('search-placeholder', 'Cari menu...')

@push('styles')
<style>
    .menu-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .4rem;
        padding: .55rem .9rem;
        border: 1px solid transparent;
        border-radius: 9px;
        font: inherit;
        font-size: .8rem;
        font-weight: 600;
        line-height: 1.2;
        text-decoration: none;
        cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease;
    }

    .menu-btn--primary {
        background: var(--brand);
        color: #FFFFFF;
        box-shadow: 0 6px 14px rgba(194, 65, 12, .18);
    }

    .menu-btn--primary:hover {
        background: var(--brand-strong);
        color: #FFFFFF;
    }

    .menu-btn--muted {
        border-color: var(--line);
        background: var(--surface-muted);
        color: var(--ink);
    }

    .menu-btn--muted:hover {
        border-color: var(--line-strong);
        color: var(--brand);
    }

    .menu-btn--edit {
        border-color: var(--line-strong);
        background: #FFFFFF;
        color: var(--ink);
    }

    .menu-btn--edit:hover {
        border-color: var(--brand);
        background: var(--brand-soft);
        color: var(--brand);
    }

    .menu-filters {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        margin-bottom: 1.25rem;
    }

    .menu-filter {
        display: inline-flex;
        align-items: center;
        padding: .45rem .9rem;
        border: 1px solid var(--line-strong);
        border-radius: 999px;
        background: #FFFFFF;
        color: var(--muted);
        font-size: .78rem;
        font-weight: 600;
        line-height: 1.2;
        text-decoration: none;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }

    .menu-filter:hover {
        border-color: var(--brand);
        color: var(--brand);
    }

    .menu-filter.is-active {
        border-color: var(--brand);
        background: var(--brand);
        color: #FFFFFF;
    }

    .menu-filter-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .5rem;
        margin: -.35rem 0 1.25rem;
        color: var(--muted);
        font-size: .8rem;
    }

    .menu-filter-summary strong {
        color: var(--ink);
        font-weight: 600;
    }

    .menu-filter-summary a {
        color: var(--brand);
        font-weight: 600;
        text-decoration: none;
    }

    .menu-filter-summary a:hover {
        text-decoration: underline;
    }

    .menu-section {
        margin-bottom: 2rem;
    }

    .menu-section:last-child {
        margin-bottom: 0;
    }

    .menu-section__head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: .8rem;
    }

    .menu-section__title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        letter-spacing: -.01em;
    }

    .menu-section__count {
        color: var(--muted);
        font-size: .75rem;
        font-weight: 500;
    }

    .menu-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.1rem;
    }

    .menu-card {
        display: flex;
        flex-direction: column;
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 16px;
        background: #FFFFFF;
        box-shadow: 0 1px 2px rgba(28, 25, 23, .03);
        transition: border-color .15s ease, box-shadow .15s ease;
    }

    .menu-card:hover {
        border-color: #E7C9B8;
        box-shadow: 0 12px 30px rgba(28, 25, 23, .08);
    }

    .menu-card__media {
        position: relative;
        aspect-ratio: 4 / 3;
        overflow: hidden;
        border-radius: 15px 15px 0 0;
        background: #F5F1EA;
    }

    .menu-card__media img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .3s ease;
    }

    .menu-card:hover .menu-card__media img {
        transform: scale(1.03);
    }

    .menu-card__placeholder {
        display: grid;
        place-items: center;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, var(--brand-soft), #F5F1EA);
        color: var(--brand);
    }

    .menu-card__badges {
        position: absolute;
        top: .75rem;
        right: .75rem;
        left: .75rem;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: .35rem;
        pointer-events: none;
    }

    .menu-badge {
        display: inline-flex;
        align-items: center;
        padding: .25rem .55rem;
        border-radius: 999px;
        font-size: .66rem;
        font-weight: 700;
        letter-spacing: .02em;
        line-height: 1.2;
        box-shadow: 0 2px 8px rgba(28, 25, 23, .12);
    }

    .menu-badge--available {
        background: rgba(22, 101, 52, .92);
        color: #FFFFFF;
    }

    .menu-badge--unavailable {
        background: rgba(153, 27, 27, .92);
        color: #FFFFFF;
    }

    .menu-badge--featured {
        background: rgba(202, 138, 4, .95);
        color: #FFFFFF;
    }

    .menu-card__body {
        display: flex;
        flex: 1;
        flex-direction: column;
        padding: 1rem 1.1rem 1.1rem;
    }

    .menu-card__topline {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
    }

    .menu-card__category {
        overflow: hidden;
        color: var(--brand);
        font-size: .66rem;
        font-weight: 700;
        letter-spacing: .1em;
        text-overflow: ellipsis;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .menu-card__price {
        flex: 0 0 auto;
        color: var(--ink);
        font-size: .82rem;
        font-weight: 700;
    }

    .menu-card__title {
        margin: .35rem 0 .35rem;
        font-size: 1.02rem;
        font-weight: 700;
        letter-spacing: -.01em;
        line-height: 1.3;
    }

    .menu-card__desc {
        display: -webkit-box;
        margin: 0;
        overflow: hidden;
        color: var(--muted);
        font-size: .78rem;
        line-height: 1.45;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
    }

    .menu-card__footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        margin-top: auto;
        padding-top: .9rem;
        border-top: 1px solid var(--line);
    }

    .menu-more {
        position: relative;
    }

    .menu-more__summary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border: 1px solid var(--line-strong);
        border-radius: 9px;
        background: #FFFFFF;
        color: var(--muted);
        cursor: pointer;
        list-style: none;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }

    .menu-more__summary::-webkit-details-marker {
        display: none;
    }

    .menu-more__summary:hover,
    .menu-more[open] .menu-more__summary {
        border-color: var(--brand);
        background: var(--brand-soft);
        color: var(--brand);
    }

    .menu-more__menu {
        position: absolute;
        right: 0;
        bottom: calc(100% + .4rem);
        z-index: 30;
        width: 11rem;
        padding: .35rem;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: #FFFFFF;
        box-shadow: 0 14px 30px rgba(28, 25, 23, .14);
    }

    .menu-more__link {
        display: flex;
        align-items: center;
        width: 100%;
        padding: .5rem .6rem;
        border: 0;
        border-radius: 7px;
        background: transparent;
        color: var(--ink);
        font: inherit;
        font-size: .78rem;
        font-weight: 600;
        text-align: left;
        text-decoration: none;
        cursor: pointer;
    }

    .menu-more__link:hover {
        background: var(--surface-muted);
        color: var(--brand);
    }

    .menu-more__link--danger {
        color: #B91C1C;
    }

    .menu-more__link--danger:hover {
        background: #FEE2E2;
        color: #991B1B;
    }

    .menu-more__divider {
        height: 1px;
        margin: .25rem .2rem;
        background: var(--line);
    }

    .menu-more__form {
        margin: 0;
    }

    .menu-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 3.5rem 1.5rem;
        border: 1px dashed var(--line-strong);
        border-radius: 16px;
        background: rgba(255, 255, 255, .6);
        text-align: center;
    }

    .menu-empty__icon {
        display: grid;
        place-items: center;
        width: 56px;
        height: 56px;
        margin-bottom: 1rem;
        border-radius: 50%;
        background: var(--brand-soft);
        color: var(--brand);
    }

    .menu-empty h2 {
        margin: 0 0 .3rem;
        font-size: 1.1rem;
        font-weight: 700;
    }

    .menu-empty p {
        max-width: 28rem;
        margin: 0 0 1rem;
        color: var(--muted);
        font-size: .85rem;
        line-height: 1.5;
    }

    @media (max-width: 1100px) {
        .menu-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 700px) {
        .menu-grid {
            grid-template-columns: 1fr;
        }

        .menu-card__media {
            aspect-ratio: 16 / 9;
        }
    }
</style>
@endpush

@section('body')
    @php
        $filterQuery = $search !== '' ? ['search' => $search] : [];
        $groupedMenus = $menus->groupBy('category_id');
    @endphp

    <div class="page-head">
        <div>
            <p class="eyebrow">Katalog</p>
            <h1 class="page-title">Menu</h1>
            <p class="page-sub">Kelola daftar menu restoran.</p>
        </div>
        <a class="menu-btn menu-btn--primary" href="{{ route('admin.menus.create') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            Tambah Menu
        </a>
    </div>

    <nav class="menu-filters" aria-label="Filter kategori menu">
        <a class="menu-filter {{ $categorySlug === '' ? 'is-active' : '' }}"
            href="{{ route('admin.menus.index', $filterQuery) }}"
            @if ($categorySlug === '') aria-current="page" @endif>
            Semua
        </a>
        @foreach ($categories as $category)
            <a class="menu-filter {{ $categorySlug === $category->slug ? 'is-active' : '' }}"
                href="{{ route('admin.menus.index', array_merge($filterQuery, ['category' => $category->slug])) }}"
                @if ($categorySlug === $category->slug) aria-current="page" @endif>
                {{ $category->name }}
            </a>
        @endforeach
    </nav>

    @if ($search !== '' || $categorySlug !== '')
        <div class="menu-filter-summary">
            <span>
                @if ($search !== '')
                    Hasil untuk <strong>&ldquo;{{ $search }}&rdquo;</strong>
                @endif
                @if ($search !== '' && $categorySlug !== '')
                    <span aria-hidden="true">&middot;</span>
                @endif
                @if ($categorySlug !== '')
                    @if ($activeCategory)
                        Kategori <strong>{{ $activeCategory->name }}</strong>
                    @else
                        <strong>Kategori tidak ditemukan</strong>
                    @endif
                @endif
            </span>
            <a href="{{ route('admin.menus.index') }}">Reset filter</a>
        </div>
    @endif

    @forelse ($groupedMenus as $items)
        @php($category = $items->first()->category)

        <section class="menu-section" aria-labelledby="category-{{ $category?->id ?? 'none' }}">
            <div class="menu-section__head">
                <h2 class="menu-section__title" id="category-{{ $category?->id ?? 'none' }}">
                    {{ $category?->name ?? 'Tanpa Kategori' }}
                </h2>
                <span class="menu-section__count">{{ $items->count() }} menu</span>
            </div>

            <div class="menu-grid">
                @foreach ($items as $menu)
                    @php($imageUrl = $menu->imageUrl())

                    <article class="menu-card">
                        <div class="menu-card__media">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}"
                                    alt="{{ $menu->name }}" width="640" height="480" loading="lazy">
                            @else
                                <div class="menu-card__placeholder" aria-hidden="true">
                                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="16" rx="3"/>
                                        <circle cx="8.5" cy="9.5" r="1.5"/>
                                        <path d="m21 15-4.5-4.5L7 20"/>
                                    </svg>
                                </div>
                            @endif

                            <div class="menu-card__badges">
                                @if ($menu->is_available)
                                    <span class="menu-badge menu-badge--available">Tersedia</span>
                                @else
                                    <span class="menu-badge menu-badge--unavailable">Tidak tersedia</span>
                                @endif

                                @if ($menu->is_featured)
                                    <span class="menu-badge menu-badge--featured">Unggulan</span>
                                @endif
                            </div>
                        </div>

                        <div class="menu-card__body">
                            <div class="menu-card__topline">
                                <span class="menu-card__category">{{ $menu->category?->name ?? 'Tanpa kategori' }}</span>
                                <span class="menu-card__price">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                            </div>

                            <h3 class="menu-card__title">{{ $menu->name }}</h3>
                            <p class="menu-card__desc">
                                {{ $menu->description ? \Illuminate\Support\Str::limit($menu->description, 90) : 'Belum ada deskripsi.' }}
                            </p>

                            <div class="menu-card__footer">
                                <a class="menu-btn menu-btn--edit" href="{{ route('admin.menus.edit', $menu) }}">
                                    Edit
                                </a>

                                <details class="menu-more">
                                    <summary class="menu-more__summary"
                                        aria-label="Aksi untuk {{ $menu->name }}">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"
                                            aria-hidden="true">
                                            <circle cx="5" cy="12" r="1.8"/>
                                            <circle cx="12" cy="12" r="1.8"/>
                                            <circle cx="19" cy="12" r="1.8"/>
                                        </svg>
                                    </summary>

                                    <div class="menu-more__menu">
                                        <a class="menu-more__link" href="{{ route('admin.menus.edit', $menu) }}">
                                            Edit menu
                                        </a>
                                        <div class="menu-more__divider" aria-hidden="true"></div>
                                        <form class="menu-more__form" method="POST"
                                            action="{{ route('admin.menus.destroy', $menu) }}"
                                            onsubmit="return confirm('Hapus menu ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="menu-more__link menu-more__link--danger">
                                                Hapus menu
                                            </button>
                                        </form>
                                    </div>
                                </details>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <div class="menu-empty">
            <span class="menu-empty__icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 6h16M4 12h16M4 18h10"/>
                </svg>
            </span>
            <h2>{{ $search !== '' || $categorySlug !== '' ? 'Menu tidak ditemukan' : 'Belum ada menu' }}</h2>
            <p>
                {{ $search !== '' || $categorySlug !== ''
                    ? 'Tidak ada menu yang cocok dengan filter ini. Coba kata kunci atau kategori lain.'
                    : 'Tambahkan menu pertama untuk mulai mengisi katalog restoran.' }}
            </p>
            @if ($search !== '' || $categorySlug !== '')
                <a class="menu-btn menu-btn--muted" href="{{ route('admin.menus.index') }}">Reset filter</a>
            @else
                <a class="menu-btn menu-btn--primary" href="{{ route('admin.menus.create') }}">Tambah Menu</a>
            @endif
        </div>
    @endforelse
@endsection
