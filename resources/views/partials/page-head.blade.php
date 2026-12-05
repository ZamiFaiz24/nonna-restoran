{{-- Shared page header: eyebrow, title, lead, breadcrumb, optional meta. --}}
<section class="page-head">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                @foreach ($crumbs as $label => $url)
                    @if ($url)
                        <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                    @else
                        <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                    @endif
                @endforeach
            </ol>
        </nav>

        <p class="eyebrow mb-2">{{ $eyebrow }}</p>
        <h1 class="mb-3">{{ $title }}</h1>
        <p class="page-lead mb-0">{{ $lead }}</p>

        @isset($meta)
            <div class="page-meta">{!! $meta !!}</div>
        @endisset
    </div>
</section>
