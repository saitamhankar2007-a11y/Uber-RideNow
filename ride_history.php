<?php
require_once __DIR__ . '/api/config.php';
$user = requireLoginPage();
$pdo = getDB();

$stmt = $pdo->prepare("
    SELECT r.*,
           d.name AS driver_name, d.avatar AS driver_avatar,
           d.vehicle_model, d.vehicle_type, d.vehicle_number, d.rating AS driver_rating,
           p.payment_method, p.payment_status, p.transaction_ref, p.paid_at, p.amount
    FROM rides r
    INNER JOIN drivers d ON d.id = r.driver_id
    INNER JOIN payments p ON p.ride_id = r.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC, r.id DESC
");
$stmt->execute([(int)$user['id']]);
$rides = $stmt->fetchAll();

$pageTitle = 'My Rides';
$activePage = 'history';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main class="rn-page-narrow">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
        <div>
            <h1 style="margin: 0 0 4px; font-size: 1.45rem; font-weight: 800;">Your Rides</h1>
            <p style="margin: 0; font-size: 0.9rem; color: var(--text-secondary);">View past bookings, ride details, and payment receipts.</p>
        </div>
        <a href="home.php" class="rn-btn rn-btn-primary rn-btn-sm">Book New Ride</a>
    </div>

    <?php if (empty($rides)): ?>
        <section class="rn-card" style="text-align: center; padding: 40px 20px;">
            <h2 style="margin: 0 0 8px; font-size: 1.2rem;">No rides yet</h2>
            <p style="margin: 0 0 18px; color: var(--text-secondary); font-size: 0.92rem;">
                When you book a cab with RideNow, your trips and payment receipts will appear here.
            </p>
            <a href="home.php" class="rn-btn rn-btn-primary">Book Your First Ride</a>
        </section>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 14px;">
            <?php foreach ($rides as $r):
                $isPaid = $r['payment_status'] === 'PAID';
                $isCancelled = $r['status'] === 'CANCELLED';
            ?>
            <article class="rn-card rn-history-card">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <strong style="font-size: 0.98rem;"><?= e($r['ride_code']) ?></strong>
                        <span style="font-size: 0.82rem; color: var(--text-muted); margin-left: 8px;">
                            <?= e(date('d M Y, g:i A', strtotime($r['created_at']))) ?>
                        </span>
                    </div>
                    <div style="display: flex; gap: 6px; align-items: center;">
                        <span class="rn-badge <?= $isCancelled ? 'rn-badge-danger' : ($r['status'] === 'COMPLETED' ? 'rn-badge-green' : 'rn-badge-dark') ?>">
                            <?= e($r['status']) ?>
                        </span>
                        <?php if (!$isCancelled): ?>
                        <span class="rn-badge <?= $isPaid ? 'rn-badge-green' : 'rn-badge-amber' ?>">
                            <?= e($r['payment_status']) ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="rn-route-line">
                    <div class="rn-route-stop">
                        <small>PICKUP</small>
                        <?= e($r['pickup_address']) ?>
                    </div>
                    <div class="rn-route-stop">
                        <small>DROP</small>
                        <?= e($r['drop_address']) ?>
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; padding-top: 10px; border-top: 1px solid var(--bg-subtle);">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <img src="<?= e($r['driver_avatar']) ?>" alt="<?= e($r['driver_name']) ?>" class="rn-driver-avatar" style="width: 38px; height: 38px;">
                        <div style="font-size: 0.85rem;">
                            <div style="font-weight: 700;"><?= e($r['driver_name']) ?> (★ <?= e(number_format((float)$r['driver_rating'], 1)) ?>)</div>
                            <div style="color: var(--text-secondary);">
                                <?= e($r['vehicle_model']) ?> • <?= e($r['vehicle_number']) ?> • <?= e((string)$r['distance_km']) ?> km
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; margin-left: auto;">
                        <strong style="font-size: 1.1rem;">₹<?= e(number_format((float)$r['total_fare'], 2)) ?></strong>
                        <?php if (!$isCancelled): ?>
                            <a href="payment.php?ride_id=<?= (int)$r['id'] ?>" class="rn-btn <?= $isPaid ? 'rn-btn-secondary' : 'rn-btn-primary' ?> rn-btn-sm">
                                <?= $isPaid ? 'View Receipt' : 'Pay Now' ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
