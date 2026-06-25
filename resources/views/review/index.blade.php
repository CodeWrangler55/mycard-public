<x-layouts.app :title="'Review Cards | mycard'">
    <section class="page-heading">
        <div>
            <p class="eyebrow">Review Cards</p>
            <h1>Unsent encounters stay here until you mark them sent.</h1>
        </div>
    </section>

    <section class="list-grid">
        @forelse ($encounters as $encounter)
            <a href="{{ route('review.show', $encounter['encounter_id']) }}" class="encounter-card">
                <div class="encounter-meta">
                    <span class="status-pill">{{ str_replace('_', ' ', $encounter['status']) }}</span>
                    <strong>{{ trim(($encounter['contact']['first_name'] ?? '').' '.($encounter['contact']['last_name'] ?? '')) ?: 'Awaiting details' }}</strong>
                    <span>{{ $encounter['capture']['label'] ?? $encounter['capture']['city'] ?? 'No location label' }}</span>
                </div>
                <small>{{ \Illuminate\Support\Carbon::parse($encounter['capture_timestamp_utc'])->toDayDateTimeString() }}</small>
            </a>
        @empty
            <article class="empty-card">
                <h2>No cards are waiting.</h2>
                <p>Your review queue is clear.</p>
            </article>
        @endforelse
    </section>
</x-layouts.app>
