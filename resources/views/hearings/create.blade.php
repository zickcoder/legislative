@extends('layouts.public-feedback')

@section('title', 'Create Hearing')

@section('content')
    @include('hearings.partials.scheduling-styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

    <div class="hs-page">
        <section class="pf-page-heading">
            <div>
                <a href="{{ route('hearings.index') }}" class="pf-back-link">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Back to Hearing Scheduling</span>
                </a>
                <span class="pf-eyebrow"><span class="pf-eyebrow-dot"></span> MODULE 01 / NEW HEARING</span>
                <h1>Create Hearing</h1>
                <p>Schedule a new legislative hearing. A new hearing is automatically saved with Scheduled status.</p>
            </div>
            <div class="pf-heading-meta">
                <span class="pf-heading-meta-label">DEFAULT STATUS</span>
                <strong>Scheduled</strong>
            </div>
        </section>

        @if ($errors->any())
            <div class="hs-alert pf-alert pf-alert-error mb-3" role="alert">
                <strong>Please review the highlighted fields.</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('hearings.store') }}" method="POST" class="hs-form-shell">
            @csrf

            <section class="hs-form-card">
                <div class="pf-card-header px-0 pt-0">
                    <div>
                        <span class="pf-section-kicker">HEARING INFORMATION</span>
                        <h2>Basic Details</h2>
                    </div>
                    <span class="pf-record-count"><span>*</span> Required</span>
                </div>

                <div class="hs-form-grid">
                    <div class="hs-field hs-field-full">
                        <label for="title">Hearing Title <span>*</span></label>
                        <input class="hs-control" type="text" id="title" name="title" value="{{ old('title') }}" maxlength="255" required>
                        @error('title')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field hs-field-full">
                        <label for="legislative_matter">Legislative Matter <span>*</span></label>
                        <input class="hs-control" type="text" id="legislative_matter" name="legislative_matter" value="{{ old('legislative_matter') }}" maxlength="255" required>
                        @error('legislative_matter')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field hs-field-full">
                        <label for="description">Description <span>*</span></label>
                        <textarea id="description" name="description" rows="4" required>{{ old('description') }}</textarea>
                        @error('description')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="hearing_date">Hearing Date <span>*</span></label>
                        <input type="date" id="hearing_date" name="hearing_date" value="{{ old('hearing_date') }}" required>
                        @error('hearing_date')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="start_time">Start Time <span>*</span></label>
                        <input type="time" id="start_time" name="start_time" value="{{ old('start_time') }}" required>
                        @error('start_time')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="end_time">End Time <span>*</span></label>
                        <input type="time" id="end_time" name="end_time" value="{{ old('end_time') }}" required>
                        @error('end_time')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="venue">Venue <span>*</span></label>
                        <input class="hs-control" type="text" id="venue" name="venue" value="{{ old('venue') }}" maxlength="255" required>
                        <span class="hs-help">Use the map below to select the exact location. The venue name remains a separate descriptive field.</span>
                        @error('venue')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="room_type">Room Type</label>
                        <select class="hs-control" id="room_type" name="room_type">
                            <option value="">— Select Room Type —</option>
                            @foreach(['Plenary Hall', 'Committee Room', 'Conference Room', 'Session Hall', 'Audio-Visual Room (AVR)', 'Online / Virtual', 'Other'] as $type)
                                <option value="{{ $type }}" {{ old('room_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('room_type')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="venue_room">Specific Room / Area</label>
                        <input class="hs-control" type="text" id="venue_room" name="venue_room" value="{{ old('venue_room') }}" maxlength="100" placeholder="e.g. Committee Room B, 3rd Floor">
                        <span class="hs-help">The specific room or area within the venue.</span>
                        @error('venue_room')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field hs-field-full">
                        <label for="locationSearch">Find Venue on Map</label>
                        <div class="hs-search-row">
                            <input class="hs-control" type="search" id="locationSearch" placeholder="Search for a venue or place...">
                            <button type="button" class="pf-action" id="locationSearchBtn">
                                <i class="fa-solid fa-magnifying-glass"></i> Search
                            </button>
                        </div>
                        <div id="locationSearchLoading" class="hs-help" hidden>Searching for matching places...</div>
                        <div id="locationSearchError" class="hs-error" hidden></div>
                        <div id="locationSearchResults" class="hs-search-results"></div>
                    </div>

                    <div class="hs-field hs-field-full">
                        <div class="hs-map-box">
                            <div id="hearingMap" class="hs-map" aria-label="Venue location map"></div>
                        </div>
                        <span class="hs-help">Click the map or drag the marker to select the venue location. Latitude and longitude are automatically filled and cannot be typed manually.</span>
                    </div>

                    <div class="hs-field">
                        <label for="venue_latitude">Venue Latitude</label>
                        <input class="hs-control hs-readonly" type="text" id="venue_latitude" name="venue_latitude" value="{{ old('venue_latitude') }}" readonly aria-readonly="true">
                        @error('venue_latitude')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="venue_longitude">Venue Longitude</label>
                        <input class="hs-control hs-readonly" type="text" id="venue_longitude" name="venue_longitude" value="{{ old('venue_longitude') }}" readonly aria-readonly="true">
                        @error('venue_longitude')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field">
                        <label for="geofence_radius">Geofence Radius (meters)</label>
                        <input class="hs-control" type="number" id="geofence_radius" name="geofence_radius" min="1" step="1" value="{{ old('geofence_radius', 100) }}">
                        <span class="hs-help">Used later by attendance geofencing around the selected map location.</span>
                        @error('geofence_radius')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field hs-field-full">
                        <label for="agenda">Agenda <span>*</span></label>
                        <textarea id="agenda" name="agenda" rows="4" required>{{ old('agenda') }}</textarea>
                        @error('agenda')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field hs-field-full">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                        @error('notes')<span class="hs-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="hs-field hs-field-full">
                        <div class="hs-form-actions">
                            <a href="{{ route('hearings.index') }}" class="pf-action">Cancel</a>
                            <button type="submit" class="pf-action pf-action-primary">
                                <i class="fa-solid fa-circle-check"></i>
                                Confirm &amp; Save
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </form>
    </div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const latitudeInput = document.getElementById('venue_latitude');
        const longitudeInput = document.getElementById('venue_longitude');
        const radiusInput = document.getElementById('geofence_radius');
        const searchInput = document.getElementById('locationSearch');
        const searchButton = document.getElementById('locationSearchBtn');
        const resultsContainer = document.getElementById('locationSearchResults');
        const loadingIndicator = document.getElementById('locationSearchLoading');
        const errorContainer = document.getElementById('locationSearchError');

        const initialLatitude = Number.parseFloat(latitudeInput.value);
        const initialLongitude = Number.parseFloat(longitudeInput.value);
        const hasInitialLocation = Number.isFinite(initialLatitude) && Number.isFinite(initialLongitude);
        const initialCenter = hasInitialLocation ? [initialLatitude, initialLongitude] : [14.8136, 121.0458];
        const map = L.map('hearingMap').setView(initialCenter, hasInitialLocation ? 16 : 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: 19,
        }).addTo(map);

        let marker = null;
        let geofenceCircle = null;

        const updateGeofenceCircle = (latitude, longitude) => {
            if (geofenceCircle) {
                map.removeLayer(geofenceCircle);
                geofenceCircle = null;
            }
            const radius = Number.parseInt(radiusInput.value, 10);
            if (Number.isFinite(radius) && radius >= 1) {
                geofenceCircle = L.circle([latitude, longitude], {
                    color: '#48688f',
                    fillColor: '#48688f',
                    fillOpacity: 0.15,
                    radius,
                }).addTo(map);
            }
        };

        const updateLocation = (latitude, longitude) => {
            latitudeInput.value = Number(latitude).toFixed(8);
            longitudeInput.value = Number(longitude).toFixed(8);
            updateGeofenceCircle(Number(latitude), Number(longitude));
        };

        const setMarker = (latitude, longitude) => {
            if (!marker) {
                marker = L.marker([latitude, longitude], { draggable: true }).addTo(map);
                marker.on('drag', () => {
                    const position = marker.getLatLng();
                    updateLocation(position.lat, position.lng);
                });
            } else {
                marker.setLatLng([latitude, longitude]);
            }
            updateLocation(latitude, longitude);
        };

        if (hasInitialLocation) {
            setMarker(initialLatitude, initialLongitude);
        }

        radiusInput.addEventListener('input', () => {
            if (marker) {
                const position = marker.getLatLng();
                updateGeofenceCircle(position.lat, position.lng);
            }
        });

        const searchLocation = async () => {
            const query = searchInput.value.trim();
            resultsContainer.replaceChildren();
            errorContainer.hidden = true;

            if (!query) {
                errorContainer.textContent = 'Enter a place to search.';
                errorContainer.hidden = false;
                return;
            }

            loadingIndicator.hidden = false;
            searchButton.disabled = true;

            try {
                const response = await fetch(`{{ route('location.search') }}?${new URLSearchParams({ q: query })}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!response.ok) throw new Error(`Location search failed with status ${response.status}.`);

                const locations = await response.json();
                if (!locations.length) {
                    errorContainer.textContent = 'No matching places found.';
                    errorContainer.hidden = false;
                    return;
                }

                locations.slice(0, 8).forEach((location) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'hs-search-result';
                    button.textContent = location.display_name;
                    button.addEventListener('click', () => {
                        const latitude = Number.parseFloat(location.lat);
                        const longitude = Number.parseFloat(location.lon);
                        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;
                        setMarker(latitude, longitude);
                        map.setView([latitude, longitude], 16);
                        resultsContainer.replaceChildren();
                        searchInput.value = '';
                    });
                    resultsContainer.appendChild(button);
                });
            } catch (error) {
                console.error(error);
                errorContainer.textContent = 'Venue search is unavailable right now.';
                errorContainer.hidden = false;
            } finally {
                loadingIndicator.hidden = true;
                searchButton.disabled = false;
            }
        };

        searchButton.addEventListener('click', searchLocation);
        searchInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                searchLocation();
            }
        });
        map.on('click', (event) => setMarker(event.latlng.lat, event.latlng.lng));
    });
</script>
@endpush
