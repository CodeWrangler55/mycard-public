<x-layouts.app :title="'History | mycard'">
    <section class="page-heading">
        <div>
            <p class="eyebrow">History</p>
            <h1>Search every encounter, context note, and follow-up draft.</h1>
        </div>
        <form method="GET" class="search-form">
            <input type="search" name="q" value="{{ $query }}" placeholder="Search by name, company, city, or phone">
            <button type="submit" class="quiet-button">Search</button>
        </form>
    </section>

    <section class="history-table">
        @foreach ($encounters as $encounter)
            @php($lastMessage = collect($encounter['message_history'] ?? [])->last())
            <article class="history-row">
                <div>
                    <strong>{{ trim(($encounter['contact']['first_name'] ?? '').' '.($encounter['contact']['last_name'] ?? '')) ?: ($encounter['contact']['company'] ?? 'Unidentified contact') }}</strong>
                    <p>{{ $encounter['capture']['label'] ?? $encounter['capture']['city'] ?? 'No location label' }}</p>
                </div>
                <div>
                    <span class="status-pill">{{ str_replace('_', ' ', $encounter['status']) }}</span>
                    <small>{{ \Illuminate\Support\Carbon::parse($encounter['capture_timestamp_utc'])->toDayDateTimeString() }}</small>
                </div>
                <div>
                    @if ($lastMessage)
                        <p>{{ $lastMessage['channel'] }} opened {{ \Illuminate\Support\Carbon::parse($lastMessage['handoff_at'])->toDayDateTimeString() }}</p>
                        <small>{{ $lastMessage['confirmed_sent_at'] ? 'Confirmed sent '.\Illuminate\Support\Carbon::parse($lastMessage['confirmed_sent_at'])->toDayDateTimeString() : 'Awaiting manual send confirmation' }}</small>
                    @else
                        <p>No follow-up drafted yet.</p>
                    @endif
                </div>
                <a href="{{ route('review.show', $encounter['encounter_id']) }}" class="text-link">Open</a>
            </article>
        @endforeach
    </section>
</x-layouts.app>
