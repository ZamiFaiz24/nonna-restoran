<a class="team-mini" href="{{ route('team') }}">
    <img src="{{ asset('img/thumb-' . $member['image']) }}" alt="{{ $member['name'] }}" loading="lazy"
        decoding="async">
    <strong>{{ $member['name'] }}</strong>
    <span>{{ $member['role'] }}</span>
</a>
