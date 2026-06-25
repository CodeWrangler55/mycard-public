<x-layouts.app :title="'Dashboard | mycard'" :poll-url="$activeEncounter ? route('encounters.presence', $activeEncounter['encounter_id']) : null">
    <section class="dashboard-grid">
        <article class="lead-card">
            <p class="eyebrow">Path 1</p>
            <h1>Capture their card in the moment.</h1>
            <p class="lede">Photograph the card, preserve the encounter immediately, decode any QR payload client-side, and route the record into review without losing context.</p>

            <form method="POST" action="{{ route('encounters.card') }}" enctype="multipart/form-data" class="stacked-form" data-geolocate-form data-location-lookup-url="{{ route('location.lookup') }}">
                @csrf
                @if ($activeEncounter)
                    <input type="hidden" name="encounter_id" value="{{ $activeEncounter['encounter_id'] }}">
                @endif
                <input type="hidden" name="qr_payload" data-qr-payload>
                <input type="hidden" name="latitude" data-latitude>
                <input type="hidden" name="longitude" data-longitude>
                <input type="hidden" name="accuracy_meters" data-accuracy>
                <input type="file" name="card_image" accept="image/*" class="camera-file-input" tabindex="-1" aria-hidden="true">

                <section class="camera-capture" data-camera-capture>
                    <div class="camera-stage" data-camera-stage>
                        <video class="camera-video" playsinline muted data-camera-video></video>
                        <canvas class="camera-canvas" data-camera-canvas hidden></canvas>
                        <img class="camera-preview" alt="Captured business card preview" data-camera-preview hidden>
                        <div class="camera-empty" data-camera-empty>
                            <strong>Business card photo</strong>
                            <p>Open the rear camera, frame the card, then capture it directly here.</p>
                        </div>
                    </div>
                    <div class="action-row">
                        <button type="button" class="primary-button" data-camera-start>Open Camera</button>
                        <button type="button" class="quiet-button" data-camera-shot disabled>Take Photo</button>
                        <button type="button" class="quiet-button" data-camera-retake hidden>Retake</button>
                    </div>
                    <p class="section-note" data-camera-status>Camera not started.</p>
                </section>
                <div class="field-row">
                    <label>
                        <span>Event or location label</span>
                        <input type="text" name="label" placeholder="Orlando meetup" data-location-label>
                    </label>
                    <label>
                        <span>City</span>
                        <input type="text" name="city" placeholder="Orlando" data-location-city>
                    </label>
                    <label>
                        <span>Region</span>
                        <input type="text" name="region" placeholder="FL" data-location-region>
                    </label>
                </div>
                <div class="action-row location-row">
                    <button type="button" class="quiet-button" data-location-button>Use Current Location</button>
                    <p class="section-note location-status" data-location-status>Location not requested.</p>
                </div>
                <button type="submit" class="primary-button">Capture Card</button>
            </form>
        </article>

        <div class="side-column">
            <article class="side-card">
                <p class="eyebrow">Path 2</p>
                <h2>Show a fresh QR code.</h2>
                <p class="lede">Generate a new encounter token every time you lead with your own contact page.</p>

                <form method="POST" action="{{ route('dashboard.qr') }}" class="stacked-form" data-geolocate-form data-location-lookup-url="{{ route('location.lookup') }}">
                    @csrf
                    <input type="hidden" name="latitude" data-latitude>
                    <input type="hidden" name="longitude" data-longitude>
                    <input type="hidden" name="accuracy_meters" data-accuracy>
                    <label>
                        <span>Event or location label</span>
                        <input type="text" name="label" placeholder="CIO breakfast" data-location-label>
                    </label>
                    <div class="field-row two-up">
                        <label>
                            <span>City</span>
                            <input type="text" name="city" placeholder="Orlando" data-location-city>
                        </label>
                        <label>
                            <span>Region</span>
                            <input type="text" name="region" placeholder="FL" data-location-region>
                        </label>
                    </div>
                    <div class="action-row location-row">
                        <button type="button" class="quiet-button" data-location-button>Use Current Location</button>
                        <p class="section-note location-status" data-location-status>Location not requested.</p>
                    </div>
                    <button type="submit" class="primary-button secondary-tone">Show QR Code</button>
                </form>
            </article>

            @if ($activeEncounter && $activeSvg)
                <article class="side-card">
                    <p class="eyebrow">Active Encounter</p>
                    <h2>Waiting for them to open your page.</h2>
                    <p class="lede">Created {{ \Illuminate\Support\Carbon::parse($activeEncounter['created_at'])->diffForHumans() }}. When the page opens, this panel updates in place.</p>
                    <div class="qr-wrap">{!! $activeSvg !!}</div>
                    <div class="signal-card" data-presence-indicator>
                        @if ($activeEncounter['public_page']['opened_at'])
                            <strong>Page opened</strong>
                            <span>{{ \Illuminate\Support\Carbon::parse($activeEncounter['public_page']['opened_at'])->toDayDateTimeString() }}</span>
                        @else
                            <strong>Waiting</strong>
                            <span>No page open recorded yet.</span>
                        @endif
                    </div>
                    <div class="action-row">
                        <a href="{{ $activePublicUrl }}" class="quiet-button" target="_blank" rel="noreferrer">Open Landing Page</a>
                        <button type="button" class="quiet-button" data-copy-text="{{ $activePublicUrl }}">Copy Link</button>
                        <a href="{{ route('review.show', $activeEncounter['encounter_id']) }}" class="quiet-button">Continue Intake</a>
                    </div>
                </article>
            @else
                <article class="side-card">
                    <p class="eyebrow">Workflow</p>
                    <h2>One encounter at a time.</h2>
                    <p class="lede">Capture immediately, then complete the details later from Review with the original image, context, and follow-up log intact.</p>
                </article>
            @endif
        </div>
    </section>

    <section class="metrics-grid">
        <article class="metric-card">
            <p class="eyebrow">Queue</p>
            <span class="metric-value">{{ $pendingCount }}</span>
            <p class="section-note">Encounters still waiting on details or confirmed send.</p>
            <a href="{{ route('review.index') }}" class="text-link">Open Review Cards</a>
        </article>
        <article class="metric-card">
            <p class="eyebrow">Recent</p>
            <div class="record-list">
                @foreach ($recentEncounters as $encounter)
                    <div class="record-row">
                        <a href="{{ route('review.show', $encounter['encounter_id']) }}">
                            <span class="record-title">{{ trim(($encounter['contact']['first_name'] ?? '').' '.($encounter['contact']['last_name'] ?? '')) ?: ($encounter['contact']['company'] ?? 'Unidentified contact') }}</span>
                            <span class="record-meta">{{ $encounter['capture']['label'] ?? $encounter['capture']['city'] ?? 'No location label' }}</span>
                        </a>
                        <a href="{{ route('review.show', $encounter['encounter_id']) }}" class="text-link">Open</a>
                    </div>
                @endforeach
            </div>
        </article>
        <article class="metric-card">
            <p class="eyebrow">Archive</p>
            <span class="metric-value">{{ count($recentEncounters) }}</span>
            <p class="section-note">The latest encounters remain close at hand, with image capture, notes, and message history preserved together.</p>
            <a href="{{ route('history.index') }}" class="text-link">Open History</a>
        </article>
    </section>
</x-layouts.app>
