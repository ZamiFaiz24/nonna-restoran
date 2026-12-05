<div class="team-card">
    <div class="team-photo">
        <img src="{{ asset('img/' . $member['image']) }}" alt="{{ $member['name'] }}" loading="lazy">
    </div>
    <div class="team-body">
        <p class="team-role mb-1">{{ $member['role'] }}</p>
        <h3 class="h5 mb-0">{{ $member['name'] }}</h3>
        <p class="team-bio">{{ $member['bio'] }}</p>
    </div>
</div>
