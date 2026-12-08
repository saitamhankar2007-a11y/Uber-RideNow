<?php
require_once __DIR__ . '/api/config.php';
$user = requireLoginPage();
$pdo = getDB();

$pickup = resolveLocation(
    $pdo,
    $_GET['pickup_id'] ?? null,
    $_GET['pickup_label'] ?? null,
    $_GET['pickup_lat'] ?? null,
    $_GET['pickup_lng'] ?? null
);
$drop = resolveLocation(
    $pdo,
    $_GET['drop_id'] ?? null,
    $_GET['drop_label'] ?? null,
    $_GET['drop_lat'] ?? null,
    $_GET['drop_lng'] ?? null
);

if (!$pickup || !$drop) {
    header('Location: home.php');
    exit;
}

$driverId = (int)($_GET['driver_id'] ?? 0);
$mode = trim((string)($_GET['mode'] ?? 'recommended'));

$ranked = getRankedAvailableDrivers($pdo, $pickup, $drop, $mode);
$selectedDriver = null;
foreach ($ranked['drivers'] as $d) {
    if ($d['id'] === $driverId) {
        $selectedDriver = $d;
        break;
    }
}
if (!$selectedDriver && !empty($ranked['drivers'])) {
    $selectedDriver = $ranked['drivers'][0];
}

$requestToken = bin2hex(random_bytes(16));

$backQuery = http_build_query(array_filter([
    'pickup_id'    => $pickup['id'],
    'pickup_lat'   => $pickup['id'] ? null : $pickup['latitude'],
    'pickup_lng'   => $pickup['id'] ? null : $pickup['longitude'],
    'pickup_label' => $pickup['id'] ? null : $pickup['name'],
    'drop_id'      => $drop['id'],
    'drop_lat'     => $drop['id'] ? null : $drop['latitude'],
    'drop_lng'     => $drop['id'] ? null : $drop['longitude'],
    'drop_label'   => $drop['id'] ? null : $drop['name'],
], static fn($v) => $v !== null && $v !== ''));

$pageTitle = 'Booking Confirmation';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main class="rn-page-narrow">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
        <div>
            <h1 style="margin: 0 0 4px; font-size: 1.45rem; font-weight: 800;">Booking Summary</h1>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-secondary);">Review your trip and driver details before confirming.</p>
        </div>
        <a href="booking.php?<?= e($backQuery) ?>" class="rn-btn rn-btn-secondary rn-btn-sm">Change Driver</a>
    </div>

    <?php if (!$selectedDriver): ?>
        <div class="rn-card" style="text-align: center; padding: 36px 20px;">
            <h2 style="margin: 0 0 8px;">Driver Unavailable</h2>
            <p style="color: var(--text-secondary); margin: 0 0 18px;">Sorry, all nearby drivers are currently booked. Please check again.</p>
            <a href="home.php" class="rn-btn rn-btn-primary">Back to Home</a>
        </div>
    <?php else: ?>
        <div id="confirmAlert" class="rn-alert rn-alert-error hidden"></div>

        <!-- Driver & Vehicle Card -->
        <section class="rn-card" style="margin-bottom: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                <div class="rn-driver-info">
                    <img src="<?= e($selectedDriver['avatar']) ?>" alt="<?= e($selectedDriver['name']) ?>" class="rn-driver-avatar" style="width: 58px; height: 58px;">
                    <div>
                        <div class="rn-driver-name-row">
                            <span class="rn-driver-name" style="font-size: 1.1rem;"><?= e($selectedDriver['name']) ?></span>
                            <span class="rn-rating-pill">★ <?= e(number_format($selectedDriver['rating'], 1)) ?></span>
                        </div>
                        <div class="rn-driver-vehicle">
                            <?= e($selectedDriver['vehicle_model']) ?> • <?= e($selectedDriver['vehicle_type']) ?>
                        </div>
                        <span class="rn-plate"><?= e($selectedDriver['vehicle_number']) ?></span>
                    </div>
                </div>
                <div style="text-align: right;">
                    <span class="rn-badge rn-badge-green">Available</span>
                    <div style="font-size: 0.85rem; color: var(--green); font-weight: 700; margin-top: 6px;">
                        Arrives in <?= e((string)$selectedDriver['pickup_eta_mins']) ?> mins
                    </div>
                </div>
            </div>
        </section>

        <!-- Trip & Fare Summary -->
        <section class="rn-card" style="margin-bottom: 16px;">
            <h2 style="margin: 0 0 14px; font-size: 1.05rem; font-weight: 800;">Trip Details</h2>
            <div class="rn-summary-list">
                <div class="rn-summary-row">
                    <span class="rn-summary-label">Pickup Address</span>
                    <span class="rn-summary-val"><?= e($pickup['address']) ?></span>
                </div>
                <div class="rn-summary-row">
                    <span class="rn-summary-label">Drop Address</span>
                    <span class="rn-summary-val"><?= e($drop['address']) ?></span>
                </div>
                <div class="rn-summary-row">
                    <span class="rn-summary-label">Selected Vehicle</span>
                    <span class="rn-summary-val"><?= e($selectedDriver['vehicle_model']) ?> (<?= e($selectedDriver['vehicle_type']) ?>)</span>
                </div>
                <div class="rn-summary-row">
                    <span class="rn-summary-label">Driver Pickup ETA</span>
                    <span class="rn-summary-val" style="color: var(--green);"><?= e((string)$selectedDriver['pickup_eta_mins']) ?> mins</span>
                </div>
                <div class="rn-summary-row">
                    <span class="rn-summary-label">Trip Distance</span>
                    <span class="rn-summary-val"><?= e((string)$selectedDriver['trip_distance_km']) ?> km</span>
                </div>
                <div class="rn-summary-row">
                    <span class="rn-summary-label">Estimated Trip Duration</span>
                    <span class="rn-summary-val"><?= e((string)$selectedDriver['trip_duration_mins']) ?> mins</span>
                </div>
                <div class="rn-summary-row">
                    <span class="rn-summary-label">Base Fare</span>
                    <span class="rn-summary-val">₹<?= e(number_format($selectedDriver['base_fare'], 2)) ?></span>
                </div>
                <div class="rn-summary-row">
                    <span class="rn-summary-label">Distance Charge (<?= e((string)$selectedDriver['trip_distance_km']) ?> km × ₹14/km)</span>
                    <span class="rn-summary-val">₹<?= e(number_format($selectedDriver['distance_fare'], 2)) ?></span>
                </div>
                <?php if ($selectedDriver['vehicle_surcharge'] > 0): ?>
                <div class="rn-summary-row">
                    <span class="rn-summary-label">SUV Upgrade</span>
                    <span class="rn-summary-val">₹<?= e(number_format($selectedDriver['vehicle_surcharge'], 2)) ?></span>
                </div>
                <?php endif; ?>
                <div class="rn-summary-row">
                    <span class="rn-summary-label"><strong>Total Fare</strong></span>
                    <span class="rn-summary-val" style="font-size: 1.25rem;"><strong>₹<?= e(number_format($selectedDriver['estimated_fare'], 2)) ?></strong></span>
                </div>
            </div>
        </section>

        <!-- Payment Method -->
        <section class="rn-card" style="margin-bottom: 18px;">
            <h2 style="margin: 0 0 6px; font-size: 1.05rem; font-weight: 800;">Payment Method</h2>
            <p style="margin: 0 0 12px; font-size: 0.85rem; color: var(--text-secondary);">
                Select how you would like to settle your fare after confirmation.
            </p>

            <div class="rn-pay-method-grid" id="paymentMethodGrid">
                <label class="rn-pay-option selected">
                    <div>
                        <strong style="display: block; font-size: 0.94rem;">Demo Online Payment</strong>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">Simulated instant digital checkout</span>
                    </div>
                    <input type="radio" name="payment_method" value="DEMO_ONLINE" checked>
                </label>

                <label class="rn-pay-option">
                    <div>
                        <strong style="display: block; font-size: 0.94rem;">Cash</strong>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">Settle fare with your driver</span>
                    </div>
                    <input type="radio" name="payment_method" value="CASH">
                </label>
            </div>
        </section>

        <button type="button" id="confirmRideBtn" class="rn-btn rn-btn-primary rn-btn-block rn-btn-lg">
            Confirm Ride • ₹<?= e(number_format($selectedDriver['estimated_fare'], 2)) ?>
        </button>

        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const radios = document.querySelectorAll('input[name="payment_method"]');
            radios.forEach(radio => {
                radio.addEventListener('change', () => {
                    document.querySelectorAll('.rn-pay-option').forEach(opt => opt.classList.remove('selected'));
                    radio.closest('.rn-pay-option').classList.add('selected');
                });
            });

            const confirmBtn = document.getElementById('confirmRideBtn');
            const alertBox = document.getElementById('confirmAlert');
            let submitting = false;

            confirmBtn.addEventListener('click', async () => {
                if (submitting) return;
                submitting = true;
                alertBox.classList.add('hidden');
                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Confirming your ride...';

                const method = document.querySelector('input[name="payment_method"]:checked')?.value || 'DEMO_ONLINE';

                try {
                    const res = await RideNow.apiRequest('api/booking.php', {
                        method: 'POST',
                        body: {
                            action: 'create',
                            request_token: <?= json_encode($requestToken) ?>,
                            pickup_id: <?= json_encode($pickup['id']) ?>,
                            pickup_lat: <?= json_encode($pickup['latitude']) ?>,
                            pickup_lng: <?= json_encode($pickup['longitude']) ?>,
                            pickup_label: <?= json_encode($pickup['name']) ?>,
                            drop_id: <?= json_encode($drop['id']) ?>,
                            drop_lat: <?= json_encode($drop['latitude']) ?>,
                            drop_lng: <?= json_encode($drop['longitude']) ?>,
                            drop_label: <?= json_encode($drop['name']) ?>,
                            driver_id: <?= json_encode($selectedDriver['id']) ?>,
                            selection_mode: <?= json_encode($mode) ?>,
                            payment_method: method
                        }
                    });
                    window.location.href = res.redirect || (`payment.php?ride_id=${res.ride_id}`);
                } catch (err) {
                    submitting = false;
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'Confirm Ride • ₹<?= e(number_format($selectedDriver['estimated_fare'], 2)) ?>';
                    alertBox.textContent = err.message;
                    alertBox.classList.remove('hidden');
                }
            });
        });
        </script>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
