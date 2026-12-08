<?php
require_once __DIR__ . '/api/config.php';
$user = requireLoginPage();

$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim($user['full_name']))[0];

$pageTitle = 'Book a Ride';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main class="rn-page">
    <div class="rn-home-grid">
        <!-- Left Booking Panel -->
        <section class="rn-card">
            <div class="rn-greeting">
                <h1><?= e($greeting) ?>, <?= e($firstName) ?></h1>
                <p>Where would you like to go in Pune today?</p>
            </div>

            <div id="homeAlert" class="rn-alert rn-alert-error hidden"></div>

            <div class="rn-route-box">
                <!-- Pickup Input -->
                <div class="rn-loc-field">
                    <label class="rn-label" for="pickupInput">Pickup Location</label>
                    <div class="rn-loc-input-box">
                        <span class="rn-loc-dot"></span>
                        <input type="text" id="pickupInput" class="rn-loc-input" placeholder="Search pickup location" autocomplete="off">
                        <div class="rn-loc-actions">
                            <button type="button" id="useCurrentLocBtn" class="rn-icon-btn" title="Use current location" aria-label="Use current location">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="M12 2v3m0 14v3M2 12h3m14 0h3"></path>
                                </svg>
                            </button>
                            <button type="button" id="clearPickupBtn" class="rn-icon-btn hidden" title="Clear pickup" aria-label="Clear pickup">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div id="pickupDropdown" class="rn-loc-dropdown hidden"></div>
                </div>

                <!-- Drop Input -->
                <div class="rn-loc-field">
                    <label class="rn-label" for="dropInput">Drop Location</label>
                    <div class="rn-loc-input-box">
                        <span class="rn-loc-dot is-drop"></span>
                        <input type="text" id="dropInput" class="rn-loc-input" placeholder="Search drop location" autocomplete="off">
                        <div class="rn-loc-actions">
                            <button type="button" id="swapLocationsBtn" class="rn-icon-btn" title="Swap pickup and drop" aria-label="Swap locations">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="17 1 21 5 17 9"></polyline>
                                    <path d="M3 11V9a4 4 0 0 1 4-4h14"></path>
                                    <polyline points="7 23 3 19 7 15"></polyline>
                                    <path d="M21 13v2a4 4 0 0 1-4 4H3"></path>
                                </svg>
                            </button>
                            <button type="button" id="clearDropBtn" class="rn-icon-btn hidden" title="Clear drop" aria-label="Clear drop">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div id="dropDropdown" class="rn-loc-dropdown hidden"></div>
                </div>
            </div>

            <!-- Quick Pune Hubs -->
            <div style="margin-top: 14px;">
                <span class="rn-label" style="margin-bottom: 4px;">Popular Pune Locations</span>
                <div id="quickChipsContainer" class="rn-quick-chips"></div>
            </div>

            <!-- Prompt before both locations are chosen -->
            <div id="selectPromptBox" class="rn-alert rn-alert-info" style="margin-top: 16px; margin-bottom: 0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0; margin-top:2px;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span>Select both pickup and drop locations to see trip distance, arrival time, and fare estimate.</span>
            </div>

            <!-- Dynamic Trip Estimate Card (STRICTLY hidden until both pickup & drop are selected) -->
            <div id="fareEstimateSection" class="rn-estimate-card hidden">
                <div class="rn-estimate-top">
                    <div>
                        <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Estimated Fare</span>
                        <div id="estTotalFare" class="rn-estimate-fare">₹0</div>
                    </div>
                    <span id="estAvailBadge" class="rn-badge rn-badge-green">Cabs Available</span>
                </div>

                <div class="rn-estimate-meta">
                    <div class="rn-meta-cell">
                        <span>Distance</span>
                        <strong id="estDistance">-- km</strong>
                    </div>
                    <div class="rn-meta-cell">
                        <span>Driver Pickup ETA</span>
                        <strong id="estPickupEta" style="color: var(--green);">-- mins</strong>
                    </div>
                    <div class="rn-meta-cell">
                        <span>Trip Duration</span>
                        <strong id="estTripDuration">-- mins</strong>
                    </div>
                </div>

                <div class="rn-fare-breakdown">
                    <div class="rn-fare-row">
                        <span>Base fare</span>
                        <span id="estBaseFare">₹50</span>
                    </div>
                    <div class="rn-fare-row">
                        <span id="estDistChargeLabel">Distance charge (₹14/km)</span>
                        <span id="estDistFare">₹0</span>
                    </div>
                    <div class="rn-fare-row">
                        <span>Estimated drop-off time</span>
                        <strong id="estArrivalTime">--</strong>
                    </div>
                </div>

                <button type="button" id="proceedToDriversBtn" class="rn-btn rn-btn-primary rn-btn-block rn-btn-lg">
                    See Available Drivers
                </button>
            </div>
        </section>

        <!-- Right Map Panel -->
        <section class="rn-card rn-map-card">
            <div class="rn-map-toolbar">
                <div>
                    <strong style="font-size: 0.98rem;">Pune Service Map</strong>
                    <div style="font-size: 0.78rem; color: var(--text-muted);">Live available cabs near your pickup point</div>
                </div>
                <div class="rn-map-legend">
                    <span class="rn-legend-item"><span class="rn-dot-green"></span> Available Cab</span>
                    <span class="rn-legend-item"><span class="rn-dot-black"></span> Selected Stop</span>
                </div>
            </div>
            <div class="rn-map-canvas-wrap">
                <canvas id="puneMapCanvas"></canvas>
            </div>
        </section>
    </div>
</main>

<script src="assets/js/map.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const pickupInput = document.getElementById('pickupInput');
    const dropInput = document.getElementById('dropInput');
    const pickupDropdown = document.getElementById('pickupDropdown');
    const dropDropdown = document.getElementById('dropDropdown');
    const clearPickupBtn = document.getElementById('clearPickupBtn');
    const clearDropBtn = document.getElementById('clearDropBtn');
    const swapBtn = document.getElementById('swapLocationsBtn');
    const geoBtn = document.getElementById('useCurrentLocBtn');
    const chipsContainer = document.getElementById('quickChipsContainer');
    const homeAlert = document.getElementById('homeAlert');
    const selectPromptBox = document.getElementById('selectPromptBox');
    const fareSection = document.getElementById('fareEstimateSection');
    const proceedBtn = document.getElementById('proceedToDriversBtn');

    if (!navigator.geolocation) {
        geoBtn.classList.add('hidden');
    }

    const map = new PuneMap('puneMapCanvas');
    let allLocations = [];
    let nearbyCars = [];
    let selectedPickup = null;
    let selectedDrop = null;
    let activeField = 'pickup';

    function hideEstimate() {
        fareSection.classList.add('hidden');
        selectPromptBox.classList.remove('hidden');
    }

    function showAlert(msg) {
        homeAlert.textContent = msg;
        homeAlert.classList.remove('hidden');
    }

    function clearAlert() {
        homeAlert.classList.add('hidden');
    }

    function renderQuickChips() {
        const featured = allLocations.slice(0, 8);
        chipsContainer.innerHTML = featured.map(loc =>
            `<button type="button" class="rn-chip" data-loc-id="${loc.id}">${loc.name}</button>`
        ).join('');

        chipsContainer.querySelectorAll('.rn-chip').forEach(btn => {
            btn.addEventListener('click', () => {
                const loc = allLocations.find(l => l.id === Number(btn.dataset.locId));
                if (!loc) return;
                if (!selectedPickup || (activeField === 'pickup' && !selectedDrop)) {
                    chooseLocation('pickup', loc);
                    activeField = 'drop';
                } else {
                    chooseLocation('drop', loc);
                }
            });
        });
    }

    function renderDropdown(type, filterText) {
        const dropdown = type === 'pickup' ? pickupDropdown : dropDropdown;
        const q = (filterText || '').trim().toLowerCase();
        const matches = allLocations.filter(loc =>
            !q || loc.name.toLowerCase().includes(q) || loc.area.toLowerCase().includes(q)
        );

        if (matches.length === 0) {
            dropdown.innerHTML = `<div class="rn-loc-option"><span class="rn-loc-option-area">No matching Pune locations found</span></div>`;
        } else {
            dropdown.innerHTML = matches.map(loc => `
                <div class="rn-loc-option" data-loc-id="${loc.id}">
                    <div>
                        <div class="rn-loc-option-name">${loc.name}</div>
                        <div class="rn-loc-option-area">${loc.address}</div>
                    </div>
                    <span class="rn-loc-option-area">${loc.area}</span>
                </div>
            `).join('');

            dropdown.querySelectorAll('[data-loc-id]').forEach(opt => {
                opt.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    const loc = allLocations.find(l => l.id === Number(opt.dataset.locId));
                    if (loc) chooseLocation(type, loc);
                });
            });
        }
        dropdown.classList.remove('hidden');
    }

    function chooseLocation(type, loc) {
        clearAlert();
        if (type === 'pickup') {
            selectedPickup = loc;
            pickupInput.value = loc.name;
            clearPickupBtn.classList.remove('hidden');
            pickupDropdown.classList.add('hidden');
            activeField = 'drop';
        } else {
            selectedDrop = loc;
            dropInput.value = loc.name;
            clearDropBtn.classList.remove('hidden');
            dropDropdown.classList.add('hidden');
        }
        map.setData({ pickup: selectedPickup, drop: selectedDrop });
        refreshEstimate();
    }

    async function refreshEstimate() {
        if (!selectedPickup || !selectedDrop) {
            hideEstimate();
            return;
        }

        const params = new URLSearchParams();
        if (selectedPickup.id) params.set('pickup_id', selectedPickup.id);
        else {
            params.set('pickup_lat', selectedPickup.latitude);
            params.set('pickup_lng', selectedPickup.longitude);
            params.set('pickup_label', selectedPickup.name);
        }

        if (selectedDrop.id) params.set('drop_id', selectedDrop.id);
        else {
            params.set('drop_lat', selectedDrop.latitude);
            params.set('drop_lng', selectedDrop.longitude);
            params.set('drop_label', selectedDrop.name);
        }

        try {
            const data = await RideNow.apiRequest('api/fare.php?' + params.toString());
            clearAlert();
            selectPromptBox.classList.add('hidden');
            fareSection.classList.remove('hidden');

            document.getElementById('estTotalFare').textContent = RideNow.formatINR(data.total_fare);
            document.getElementById('estDistance').textContent = `${data.distance_km} km`;
            document.getElementById('estTripDuration').textContent = `${data.trip_duration_mins} mins`;
            document.getElementById('estBaseFare').textContent = RideNow.formatINR(data.base_fare);
            document.getElementById('estDistChargeLabel').textContent = `Distance (${data.distance_km} km × ₹${data.per_km_rate}/km)`;
            document.getElementById('estDistFare').textContent = RideNow.formatINR(data.distance_fare);
            document.getElementById('estArrivalTime').textContent = data.arrival_time_text;

            if (data.recommended_driver) {
                document.getElementById('estPickupEta').textContent = `${data.recommended_driver.pickup_eta_mins} mins`;
                document.getElementById('estAvailBadge').textContent = `${data.available_count} Cabs Nearby`;
                document.getElementById('estAvailBadge').className = 'rn-badge rn-badge-green';
                proceedBtn.disabled = false;
            } else {
                document.getElementById('estPickupEta').textContent = 'Unavailable';
                document.getElementById('estAvailBadge').textContent = 'No Cabs Available';
                document.getElementById('estAvailBadge').className = 'rn-badge rn-badge-amber';
                proceedBtn.disabled = true;
            }
        } catch (err) {
            hideEstimate();
            showAlert(err.message);
        }
    }

    // Input listeners
    pickupInput.addEventListener('focus', () => {
        activeField = 'pickup';
        renderDropdown('pickup', pickupInput.value);
    });
    pickupInput.addEventListener('input', () => {
        selectedPickup = null;
        clearPickupBtn.classList.toggle('hidden', pickupInput.value.trim() === '');
        hideEstimate();
        map.setData({ pickup: null });
        renderDropdown('pickup', pickupInput.value);
    });
    pickupInput.addEventListener('blur', () => {
        setTimeout(() => pickupDropdown.classList.add('hidden'), 150);
    });

    dropInput.addEventListener('focus', () => {
        activeField = 'drop';
        renderDropdown('drop', dropInput.value);
    });
    dropInput.addEventListener('input', () => {
        selectedDrop = null;
        clearDropBtn.classList.toggle('hidden', dropInput.value.trim() === '');
        hideEstimate();
        map.setData({ drop: null });
        renderDropdown('drop', dropInput.value);
    });
    dropInput.addEventListener('blur', () => {
        setTimeout(() => dropDropdown.classList.add('hidden'), 150);
    });

    clearPickupBtn.addEventListener('click', () => {
        selectedPickup = null;
        pickupInput.value = '';
        clearPickupBtn.classList.add('hidden');
        hideEstimate();
        map.setData({ pickup: null });
        pickupInput.focus();
    });

    clearDropBtn.addEventListener('click', () => {
        selectedDrop = null;
        dropInput.value = '';
        clearDropBtn.classList.add('hidden');
        hideEstimate();
        map.setData({ drop: null });
        dropInput.focus();
    });

    swapBtn.addEventListener('click', () => {
        const prevPickup = selectedPickup;
        const prevDrop = selectedDrop;
        selectedPickup = prevDrop;
        selectedDrop = prevPickup;
        pickupInput.value = selectedPickup ? selectedPickup.name : '';
        dropInput.value = selectedDrop ? selectedDrop.name : '';
        clearPickupBtn.classList.toggle('hidden', !selectedPickup);
        clearDropBtn.classList.toggle('hidden', !selectedDrop);
        map.setData({ pickup: selectedPickup, drop: selectedDrop });
        refreshEstimate();
    });

    geoBtn.addEventListener('click', () => {
        if (!navigator.geolocation) {
            RideNow.showToast('Location permission is not supported in this browser.', 'error');
            return;
        }
        geoBtn.disabled = true;
        navigator.geolocation.getCurrentPosition(
            async (pos) => {
                try {
                    const { latitude, longitude } = pos.coords;
                    const res = await RideNow.apiRequest(`api/locations.php?lat=${latitude}&lng=${longitude}`);
                    if (res.within_service) {
                        chooseLocation('pickup', {
                            id: null,
                            name: res.custom_label,
                            area: 'Pune',
                            address: res.custom_label,
                            latitude,
                            longitude
                        });
                        RideNow.showToast('Current location detected.', 'success');
                    } else if (res.nearest_location) {
                        chooseLocation('pickup', res.nearest_location);
                        RideNow.showToast(`Outside Pune GPS bounds; set pickup to ${res.nearest_location.name}.`, 'info');
                    }
                } catch (err) {
                    RideNow.showToast(err.message, 'error');
                } finally {
                    geoBtn.disabled = false;
                }
            },
            () => {
                geoBtn.disabled = false;
                RideNow.showToast('Unable to access your current location. Please select from the list.', 'error');
            },
            { timeout: 6000 }
        );
    });

    proceedBtn.addEventListener('click', () => {
        if (!selectedPickup || !selectedDrop) {
            showAlert('Please select both pickup and drop locations.');
            return;
        }
        const params = new URLSearchParams();
        if (selectedPickup.id) params.set('pickup_id', selectedPickup.id);
        else {
            params.set('pickup_lat', selectedPickup.latitude);
            params.set('pickup_lng', selectedPickup.longitude);
            params.set('pickup_label', selectedPickup.name);
        }
        if (selectedDrop.id) params.set('drop_id', selectedDrop.id);
        else {
            params.set('drop_lat', selectedDrop.latitude);
            params.set('drop_lng', selectedDrop.longitude);
            params.set('drop_label', selectedDrop.name);
        }
        window.location.href = 'booking.php?' + params.toString();
    });

    try {
        const initData = await RideNow.apiRequest('api/locations.php?include_drivers=1');
        allLocations = initData.locations || [];
        nearbyCars = initData.nearby_cars || [];
        renderQuickChips();
        map.setData({ locations: allLocations, drivers: nearbyCars });
    } catch (err) {
        showAlert('Could not load Pune locations. Please refresh the page.');
    }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
