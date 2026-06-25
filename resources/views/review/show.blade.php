@php
    $fullName = trim(($encounter['contact']['first_name'] ?? '').' '.($encounter['contact']['last_name'] ?? ''));
    $latestMessage = collect($encounter['message_history'] ?? [])->last();
    $latitude = $encounter['capture']['latitude'] ?? null;
    $longitude = $encounter['capture']['longitude'] ?? null;
    $accuracy = $encounter['capture']['accuracy_meters'] ?? null;
    $mapUrl = ($latitude !== null && $longitude !== null)
        ? 'https://www.google.com/maps?q='.$latitude.','.$longitude.'&z=14&output=embed'
        : null;
    $mapLink = ($latitude !== null && $longitude !== null)
        ? 'https://www.google.com/maps?q='.$latitude.','.$longitude
        : null;
    $accuracyText = $accuracy !== null ? ', accuracy '.round((float) $accuracy).'m' : '';
@endphp

<x-layouts.app :title="'Encounter Detail | mycard'">
    <section class="detail-layout">
        <article class="detail-panel media-panel">
            <p class="eyebrow">Card Detail</p>
            <h1>{{ $fullName ?: ($encounter['contact']['company'] ?? 'Captured encounter') }}</h1>
            <p class="lede">Encounter {{ $encounter['encounter_id'] }} from {{ $encounter['capture']['label'] ?? $encounter['capture']['city'] ?? 'an unlabeled location' }}.</p>

            @if ($encounter['card_image']['path'])
                <img src="{{ route('review.image', $encounter['encounter_id']) }}" alt="Business card image" class="card-image">
            @else
                <div class="image-placeholder">No card image stored for this encounter.</div>
            @endif

            @if (count($previousEncounters))
                @php($prior = $previousEncounters[0])
                <div class="repeat-notice">
                    <strong>You already met this contact.</strong>
                    <span>Previous encounter: {{ \Illuminate\Support\Carbon::parse($prior['capture_timestamp_utc'])->toFormattedDateString() }} in {{ $prior['capture']['city'] ?? $prior['capture']['label'] ?? 'an unlabeled location' }}.</span>
                </div>
            @endif

            @if ($mapUrl)
                <div class="note-block">
                    <p class="eyebrow">Capture Location</p>
                    <p class="record-meta">Latitude {{ number_format((float) $latitude, 6) }}, longitude {{ number_format((float) $longitude, 6) }}{{ $accuracyText }}.</p>
                    <iframe
                        src="{{ $mapUrl }}"
                        title="Capture location map"
                        class="location-map"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
                    <a href="{{ $mapLink }}" class="text-link" target="_blank" rel="noreferrer">Open in Google Maps</a>
                </div>
            @endif
        </article>

        <article class="detail-panel">
            <p class="eyebrow">Manual Entry</p>
            <form method="POST" action="{{ route('encounters.manual') }}" class="stacked-form">
                @csrf
                <input type="hidden" name="encounter_id" value="{{ $encounter['encounter_id'] }}">
                <div class="field-row">
                    <label><span>First name</span><input type="text" name="first_name" value="{{ $encounter['contact']['first_name'] }}"></label>
                    <label><span>Last name</span><input type="text" name="last_name" value="{{ $encounter['contact']['last_name'] }}"></label>
                </div>
                <div class="field-row">
                    <label><span>Company</span><input type="text" name="company" value="{{ $encounter['contact']['company'] }}"></label>
                    <label><span>Title</span><input type="text" name="title" value="{{ $encounter['contact']['title'] }}"></label>
                </div>
                <div class="field-row">
                    <label><span>Phone</span><input type="text" name="phone" value="{{ $encounter['contact']['phone'] }}"></label>
                    <label><span>Email</span><input type="email" name="email" value="{{ $encounter['contact']['email'] }}"></label>
                </div>
                <div class="field-row">
                    <label><span>Website</span><input type="url" name="website" value="{{ $encounter['contact']['website'] }}"></label>
                    <label><span>LinkedIn</span><input type="url" name="linkedin" value="{{ $encounter['contact']['linkedin'] }}"></label>
                </div>
                <div class="field-row">
                    <label><span>Event or location label</span><input type="text" name="label" value="{{ $encounter['capture']['label'] }}"></label>
                    <label><span>City</span><input type="text" name="city" value="{{ $encounter['capture']['city'] }}"></label>
                    <label><span>Region</span><input type="text" name="region" value="{{ $encounter['capture']['region'] }}"></label>
                </div>
                <label>
                    <span>Notes</span>
                    <textarea name="notes" rows="4">{{ $encounter['contact']['notes'] }}</textarea>
                </label>
                <button type="submit" class="primary-button">Save Details</button>
            </form>

            <div class="action-strip">
                @if ($encounter['contact']['phone'])
                    <form method="POST" action="{{ route('encounters.followup', [$encounter['encounter_id'], 'sms']) }}">
                        @csrf
                        <button type="submit" class="primary-button">Text Them</button>
                    </form>
                @endif
                @if (! $encounter['contact']['phone'] && $encounter['contact']['email'])
                    <form method="POST" action="{{ route('encounters.followup', [$encounter['encounter_id'], 'email']) }}">
                        @csrf
                        <button type="submit" class="primary-button secondary-tone">Email Them</button>
                    </form>
                @endif
                @if ($latestMessage)
                    <button type="button" class="quiet-button" data-copy-text="{{ $latestMessage['body'] }}">Copy Message</button>
                    <button type="button" class="quiet-button" data-copy-text="{{ $latestMessage['public_url'] }}">Copy Link</button>
                @endif
                <form method="POST" action="{{ route('encounters.mark-sent', $encounter['encounter_id']) }}">
                    @csrf
                    <button type="submit" class="quiet-button">Mark Sent</button>
                </form>
            </div>

            @if ($latestMessage)
                <div class="message-log">
                    <p class="eyebrow">Latest follow-up</p>
                    <pre>{{ $latestMessage['body'] }}</pre>
                </div>
            @endif
        </article>
    </section>
</x-layouts.app>
