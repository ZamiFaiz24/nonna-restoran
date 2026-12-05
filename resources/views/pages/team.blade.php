@extends('layouts.base')

@section('title', 'Tim Kami')
@section('description', 'Kenali tim dapur trattoria: head chef, pasta chef, sous chef, dan pastry chef.')

@section('body')
    @include('partials.site-navbar')

    <main>
        @include('partials.page-head', [
            'eyebrow' => 'Tim',
            'title' => 'Orang di balik dapur.',
            'lead' => 'Empat orang yang memastikan pasta tetap digulung tangan dan pizza keluar dari oven di waktu yang tepat.',
            'crumbs' => ['Tim' => null],
        ])

        <section class="section pt-0">
            <div class="container">
                <div class="row g-4">
                    @foreach ($team as $member)
                        <div class="col-12 col-sm-6 col-lg-3">
                            @include('partials.team-card', ['member' => $member])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section section--surface">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8 text-center">
                        <p class="eyebrow mb-3">Dari dapur</p>
                        <blockquote class="chef-quote mb-3">
                            “Menu yang baik tidak perlu banyak. Cukup beberapa hidangan yang dikerjakan
                            dengan benar.”
                        </blockquote>
                        <p class="text-soft mb-0">Marco Bellini · Head Chef &amp; Pendiri</p>
                    </div>
                </div>
            </div>
        </section>

        @include('partials.cta-band')
    </main>

    @include('partials.site-footer')
@endsection
