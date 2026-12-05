<a class="dish-card" href="{{ route('menu.show', $item['slug']) }}">
    @php($isEager = $eager ?? false)

    <div class="dish-media">
        <img src="{{ asset('img/card-' . $item['image']) }}" alt="{{ $item['name'] }}"
            loading="{{ $isEager ? 'eager' : 'lazy' }}"
            @if ($isEager) fetchpriority="high" @endif decoding="async">
        @isset($showCategory)
            <span class="dish-tag">{{ config('menu.categories.' . $item['category'] . '.label') }}</span>
        @endisset
    </div>
    <div class="dish-body">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <h3 class="h6 mb-0 text-ink">{{ $item['name'] }}</h3>
            <span class="dish-price">Rp {{ number_format($item['price'], 0, ',', '.') }}</span>
        </div>
        <p class="text-soft small mb-0">{{ $item['description'] }}</p>
    </div>
</a>
