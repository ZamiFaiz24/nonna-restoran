@extends('layouts.base')

@section('title', 'Menu')
@section('description', 'Menu trattoria: antipasti, pasta, pizza, secondi, dan dolci. Harga dalam rupiah.')

@php
    $firstCategory = array_key_first($categories);
    $firstItem = $items->firstWhere('category', $firstCategory);
@endphp

@push('head')
    @if ($firstItem)
        <link rel="preload" as="image" href="{{ asset('img/card-' . $firstItem['image']) }}" type="image/webp"
            fetchpriority="high">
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
                    <span><i class="bi bi-collection me-1"></i>{{ count($categories) }} kategori</span>
                    <span>
                        <i class="bi bi-cash-coin me-1"></i>
                        Rp {{ number_format($items->min('price'), 0, ',', '.') }}–{{ number_format($items->max('price'), 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </section>

        <div class="menu-filter">
            <div class="container">
                <ul class="nav menu-tabs" role="tablist" aria-label="Kategori menu">
                    @foreach ($categories as $key => $category)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $loop->first ? 'active' : '' }}" id="tab-btn-{{ $key }}"
                                data-bs-toggle="pill" data-bs-target="#tab-{{ $key }}" type="button" role="tab"
                                aria-controls="tab-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                                {{ $category['label'] }}
                                <span class="menu-tab-count">{{ $items->where('category', $key)->count() }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="container">
            <div class="tab-content">
                @foreach ($categories as $key => $category)
                    @php $categoryItems = $items->where('category', $key); @endphp

                    <section class="tab-pane fade {{ $loop->first ? 'show active' : '' }} menu-panel"
                        id="tab-{{ $key }}" role="tabpanel" aria-labelledby="tab-btn-{{ $key }}" tabindex="0">
                        <div class="menu-panel-head">
                            <h2 class="h3">{{ $category['label'] }}</h2>
                            <p>{{ $category['tagline'] }} · {{ $categoryItems->count() }} menu</p>
                        </div>

                        <div class="row g-4">
                            @foreach ($categoryItems as $item)
                                <div class="col-12 col-sm-6 col-lg-4">
                                    @include('partials.dish-card', [
                                        'item' => $item,
                                        'eager' => $loop->parent->first && $loop->first,
                                    ])
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="menu-note">
                <span><i class="bi bi-info-circle me-1"></i>Harga belum termasuk pajak 10% dan service 5%.</span>
                <a class="link-arrow" href="{{ route('booking') }}">Booking meja <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </main>

    @include('partials.site-footer')
@endsection
