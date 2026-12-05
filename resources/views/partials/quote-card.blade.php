<div class="quote-card">
    <div class="stars" aria-label="{{ $quote['rating'] }} dari 5 bintang">{{ str_repeat('★', $quote['rating']) }}</div>
    <p>“{{ $quote['quote'] }}”</p>
    <div class="quote-person">
        <span class="quote-avatar">{{ $quote['initial'] }}</span>
        <div>
            <strong>{{ $quote['name'] }}</strong>
            <span>{{ $quote['meta'] }}</span>
        </div>
    </div>
</div>
