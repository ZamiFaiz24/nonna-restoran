@extends('layouts.base')

@section('title', 'Menu')
@section('description', 'Menu trattoria: antipasti, pasta, pizza, secondi, dan dolci. Harga dalam rupiah.')

@php
    $firstItem = $items->first();

    $menuImage = function (?string $path, bool $card = true): string {
        if (! $path) {
            return asset($card ? 'img/card-pizza-margherita.webp' : 'img/pizza-margherita.webp');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_contains($path, '/')) {
            return asset('storage/'.preg_replace('#^public/#', '', $path));
        }

        return asset(($card ? 'img/card-' : 'img/').$path);
    };

    $totalItems = $categoryCounts->sum();
    $activeCategoryName = $activeCategory
        ? $categories->firstWhere('slug', $activeCategory)?->name
        : null;
@endphp

@push('head')
    @if ($firstItem)
        <link rel="preload" as="image" href="{{ $menuImage($firstItem->image) }}" fetchpriority="high">
    @endif
@endpush

@section('body')
    @include('partials.site-navbar')

    <main>
        <section class="page-head">
            <div class="container">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Menu</li>
                    </ol>
                </nav>

                <p class="eyebrow mb-2">La nostra cucina</p>
                <h1 class="mb-3">Dari dapur kami.</h1>
                <p class="page-lead mb-0">
                    Antipasti untuk dibagi, pasta dan pizza dari oven batu, lalu secondi dan dolci.
                    Semua dibuat saat dipesan, bukan disiapkan sebelumnya.
                </p>

                <div class="page-meta">
                    <span><i class="bi bi-grid me-1"></i>{{ $items->count() }} menu</span>
                    <span><i class="bi bi-collection me-1"></i>{{ $categories->count() }} kategori</span>
                    <span>
                        <i class="bi bi-cash-coin me-1"></i>
                        @if ($items->isNotEmpty())
                            Rp {{ number_format($items->min('price'), 0, ',', '.') }}–{{ number_format($items->max('price'), 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </span>
                </div>
            </div>
        </section>

        <div class="menu-filter">
            <div class="container">
                <ul class="nav menu-tabs" role="tablist" aria-label="Kategori menu">
                    <li class="nav-item" role="presentation">
                        <a class="nav-link {{ $activeCategory === null ? 'active' : '' }}" href="{{ route('menu') }}"
                            role="tab" aria-selected="{{ $activeCategory === null ? 'true' : 'false' }}">
                            Semua
                            <span class="menu-tab-count">{{ $totalItems }}</span>
                        </a>
                    </li>
                    @foreach ($categories as $category)
                        <li class="nav-item" role="presentation">
                            <a class="nav-link {{ $activeCategory === $category->slug ? 'active' : '' }}"
                                href="{{ route('menu', ['category' => $category->slug]) }}" role="tab"
                                aria-selected="{{ $activeCategory === $category->slug ? 'true' : 'false' }}">
                                {{ $category->name }}
                                <span class="menu-tab-count">{{ $categoryCounts[$category->slug] ?? 0 }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="container">
            <div class="tab-content">
                <section class="tab-pane fade show active menu-panel" role="tabpanel" tabindex="0">
                    <div class="menu-panel-head">
                        <h2 class="h3">{{ $activeCategory ? ($activeCategoryName ?? 'Menu') : 'Semua Menu' }}</h2>
                        <p>{{ $items->count() }} menu{{ $activeCategoryName ? ' di kategori ini' : '' }}</p>
                    </div>

                    <div class="row g-4">
                        @forelse ($items as $item)
                            <div class="col-12 col-sm-6 col-lg-4">
                                <a class="dish-card" href="{{ route('menu.show', $item->slug) }}">
                                    <div class="dish-media">
                                        <img src="{{ $menuImage($item->image) }}" alt="{{ $item->name }}"
                                            loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                            @if ($loop->first) fetchpriority="high" @endif decoding="async">
                                        @if ($item->category)
                                            <span class="dish-tag">{{ $item->category->name }}</span>
                                        @endif
                                    </div>
                                    <div class="dish-body">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <h3 class="h6 mb-0 text-ink">{{ $item->name }}</h3>
                                            <span class="dish-price">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                                        </div>
                                        <p class="text-soft small mb-0">{{ $item->description }}</p>
                                    </div>
                                </a>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-soft">Belum ada menu untuk kategori ini.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="menu-note">
                <span><i class="bi bi-info-circle me-1"></i>Harga belum termasuk pajak 10% dan service 5%.</span>
                <a class="link-arrow" href="{{ route('booking') }}">Booking meja <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </main>

    @include('partials.site-footer')
@endsection
