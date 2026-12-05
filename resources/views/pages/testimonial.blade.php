@extends('layouts.base')

@section('title', 'Testimoni')
@section('description', 'Cerita dan ulasan tamu tentang menu, suasana, dan pengalaman makan di trattoria.')

@section('body')
    @include('partials.site-navbar')

    <main>
        @include('partials.page-head', [
            'eyebrow' => 'Kata tamu',
            'title' => 'Cerita dari meja kami.',
            'lead' => 'Rating 4,9 dari 1.200+ tamu. Ini beberapa hal yang mereka tulis setelah makan.',
            'crumbs' => ['Testimoni' => null],
            'meta' => '<span><span class="stars">★★★★★</span> 4,9 / 5</span>
                <span><i class="bi bi-chat-quote me-1"></i>1.200+ ulasan</span>
                <span><i class="bi bi-google me-1"></i>Google &amp; Instagram</span>',
        ])

        <section class="section pt-0">
            <div class="container">
                <div class="row g-4">
                    @foreach ($quotes as $quote)
                        <div class="col-md-6 col-lg-4">
                            @include('partials.quote-card', ['quote' => $quote])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @include('partials.cta-band')
    </main>

    @include('partials.site-footer')
@endsection
