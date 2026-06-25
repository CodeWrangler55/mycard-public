<x-layouts.app :title="'Contact Page | mycard'" body-class="public-shell">
    <section class="public-card">
        <p class="eyebrow">Great meeting you</p>
        <h1>{{ $encounter['contact']['first_name'] ? 'Hi '.$encounter['contact']['first_name'].'.' : 'Hello.' }}</h1>
        <p class="lede">This page was created for your introduction with {{ $owner['name'] }}{{ $encounter['capture']['label'] ? ' at '.$encounter['capture']['label'] : '' }}.</p>

        <div class="identity-block">
            <strong>{{ $owner['name'] }}</strong>
            <span>{{ $owner['role'] }}</span>
            <p>{{ $owner['tagline'] }}</p>
        </div>

        <div class="public-actions">
            <a href="{{ route('public.contact', $encounter['public_page']['token']) }}" class="primary-button">Save Contact</a>
            <a href="{{ $owner['linkedin'] }}" class="quiet-button" target="_blank" rel="noreferrer">LinkedIn</a>
            <a href="{{ $owner['booking'] }}" class="quiet-button" target="_blank" rel="noreferrer">Book 15 min</a>
            <a href="{{ $owner['website'] }}" class="quiet-button" target="_blank" rel="noreferrer">Website</a>
        </div>
    </section>
</x-layouts.app>
