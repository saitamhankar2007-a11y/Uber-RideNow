<?php
require_once __DIR__ . '/config.php';

$user = requireLoginApi();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $rideId = (int)($_GET['ride_id'] ?? 0);
    if ($rideId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Ride ID is required.'], 422);
    }

    $stmt = $pdo->prepare("
        SELECT r.*,
               d.name AS driver_name, d.phone AS driver_phone, d.avatar AS driver_avatar,
               d.vehicle_model, d.vehicle_type, d.vehicle_number, d.rating AS driver_rating, d.total_trips,
               p.payment_method, p.payment_status, p.transaction_ref, p.paid_at
        FROM rides r
        INNER JOIN drivers d ON d.id = r.driver_id
        INNER JOIN payments p ON p.ride_id = r.id
        WHERE r.id = ? AND r.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$rideId, (int)$user['id']]);
    $ride = $stmt->fetch();

    if (!$ride) {
        jsonResponse(['success' => false, 'message' => 'Booking not found.'], 404);
    }

    jsonResponse(['success' => true, 'ride' => $ride]);
}

if ($method !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$input = getRequestInput();
if (!verifyCsrfToken($input['csrf_token'] ?? null)) {
    jsonResponse(['success' => false, 'message' => 'Your session expired. Please refresh and try again.'], 403);
}

$action = trim((string)($input['action'] ?? 'create'));

if ($action === 'cancel') {
    $rideId = (int)($input['ride_id'] ?? 0);
    if ($rideId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid ride reference.'], 422);
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            SELECT r.id, r.driver_id, r.status, p.payment_status
            FROM rides r
            INNER JOIN payments p ON p.ride_id = r.id
            WHERE r.id = ? AND r.user_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$rideId, (int)$user['id']]);
        $ride = $stmt->fetch();

        if (!$ride) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'Ride not found.'], 404);
        }
        if ($ride['status'] !== 'CONFIRMED' || $ride['payment_status'] === 'PAID') {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'This ride can no longer be cancelled.'], 409);
        }

        $pdo->prepare("UPDATE rides SET status = 'CANCELLED' WHERE id = ?")->execute([$rideId]);
        $pdo->prepare("UPDATE drivers SET status = 'AVAILABLE' WHERE id = ?")->execute([(int)$ride['driver_id']]);
        $pdo->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Your ride has been cancelled.',
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'message' => 'Unable to cancel ride right now.'], 500);
    }
}

// Create a new booking
$requestToken = trim((string)($input['request_token'] ?? ''));
if ($requestToken !== '') {
    $_SESSION['processed_booking_tokens'] = $_SESSION['processed_booking_tokens'] ?? [];
    if (isset($_SESSION['processed_booking_tokens'][$requestToken])) {
        $existingRideId = (int)$_SESSION['processed_booking_tokens'][$requestToken];
        jsonResponse([
            'success'  => true,
            'message'  => 'Ride already confirmed.',
            'ride_id'  => $existingRideId,
            'redirect' => 'payment.php?ride_id=' . $existingRideId,
        ]);
    }
}

$pickup = resolveLocation(
    $pdo,
    $input['pickup_id'] ?? null,
    $input['pickup_label'] ?? null,
    $input['pickup_lat'] ?? null,
    $input['pickup_lng'] ?? null
);

$drop = resolveLocation(
    $pdo,
    $input['drop_id'] ?? null,
    $input['drop_label'] ?? null,
    $input['drop_lat'] ?? null,
    $input['drop_lng'] ?? null
);

if (!$pickup || !$drop) {
    jsonResponse(['success' => false, 'message' => 'Please select both pickup and drop locations.'], 422);
}

$sameId = ($pickup['id'] !== null && $drop['id'] !== null && $pickup['id'] === $drop['id']);
$straightDist = haversineKm($pickup['latitude'], $pickup['longitude'], $drop['latitude'], $drop['longitude']);
if ($sameId || $straightDist < 0.25) {
    jsonResponse(['success' => false, 'message' => 'Pickup and drop locations cannot be the same.'], 422);
}

$allowedModes = ['recommended', 'nearest', 'highest_rated', 'lowest_fare', 'manual'];
$selectionMode = trim((string)($input['selection_mode'] ?? 'recommended'));
if (!in_array($selectionMode, $allowedModes, true)) {
    $selectionMode = 'recommended';
}

$paymentMethod = trim((string)($input['payment_method'] ?? 'DEMO_ONLINE'));
if (!in_array($paymentMethod, ['DEMO_ONLINE', 'CASH'], true)) {
    $paymentMethod = 'DEMO_ONLINE';
}

$requestedDriverId = isset($input['driver_id']) && is_numeric($input['driver_id'])
    ? (int)$input['driver_id']
    : 0;

try {
    $pdo->beginTransaction();

    // Fallback duplicate guard when no request_token is provided
    if ($requestToken === '') {
        $dupCheck = $pdo->prepare("
            SELECT id FROM rides
            WHERE user_id = ? AND pickup_address = ? AND drop_address = ?
              AND status = 'CONFIRMED' AND created_at >= (NOW() - INTERVAL 10 SECOND)
            LIMIT 1
        ");
        $dupCheck->execute([(int)$user['id'], $pickup['address'], $drop['address']]);
        $dupRide = $dupCheck->fetch();
        if ($dupRide) {
            $pdo->rollBack();
            jsonResponse([
                'success'  => true,
                'message'  => 'Your ride is already confirmed.',
                'ride_id'  => (int)$dupRide['id'],
                'redirect' => 'payment.php?ride_id=' . (int)$dupRide['id'],
            ]);
        }
    }

    $chosenDriver = null;

    if ($requestedDriverId > 0) {
        $drvStmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ? AND status = 'AVAILABLE' LIMIT 1 FOR UPDATE");
        $drvStmt->execute([$requestedDriverId]);
        $chosenDriver = $drvStmt->fetch();
        if (!$chosenDriver) {
            $pdo->rollBack();
            jsonResponse([
                'success' => false,
                'message' => 'This driver was just booked by another rider. Please select another available driver.'
            ], 409);
        }
    } else {
        $ranked = getRankedAvailableDrivers($pdo, $pickup, $drop, $selectionMode);
        if (empty($ranked['drivers'])) {
            $pdo->rollBack();
            jsonResponse([
                'success' => false,
                'message' => 'No drivers are currently available nearby. Please try again shortly.'
            ], 409);
        }
        $candidateId = (int)$ranked['drivers'][0]['id'];
        $drvStmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ? AND status = 'AVAILABLE' LIMIT 1 FOR UPDATE");
        $drvStmt->execute([$candidateId]);
        $chosenDriver = $drvStmt->fetch();
        if (!$chosenDriver) {
            $pdo->rollBack();
            jsonResponse([
                'success' => false,
                'message' => 'Selected driver became unavailable. Please confirm again.'
            ], 409);
        }
    }

    $pickupMetrics = calculateDriverPickupMetrics(
        (float)$chosenDriver['latitude'],
        (float)$chosenDriver['longitude'],
        $pickup['latitude'],
        $pickup['longitude']
    );

    $estimate = calculateTripEstimate(
        $pickup['latitude'],
        $pickup['longitude'],
        $drop['latitude'],
        $drop['longitude'],
        (float)$chosenDriver['fare_surcharge']
    );

    $rideCode = 'RN-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    $insertRide = $pdo->prepare("
        INSERT INTO rides (
            ride_code, user_id, driver_id,
            pickup_location_id, drop_location_id,
            pickup_address, drop_address,
            pickup_lat, pickup_lng, drop_lat, drop_lng,
            distance_km, pickup_eta_mins, trip_duration_mins,
            base_fare, distance_fare, vehicle_surcharge, total_fare,
            selection_mode, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'CONFIRMED')
    ");
    $insertRide->execute([
        $rideCode,
        (int)$user['id'],
        (int)$chosenDriver['id'],
        $pickup['id'],
        $drop['id'],
        $pickup['address'],
        $drop['address'],
        $pickup['latitude'],
        $pickup['longitude'],
        $drop['latitude'],
        $drop['longitude'],
        $estimate['distance_km'],
        $pickupMetrics['pickup_eta_mins'],
        $estimate['trip_duration_mins'],
        $estimate['base_fare'],
        $estimate['distance_fare'],
        $estimate['vehicle_surcharge'],
        $estimate['total_fare'],
        $selectionMode,
    ]);

    $rideId = (int)$pdo->lastInsertId();

    $insertPayment = $pdo->prepare("
        INSERT INTO payments (ride_id, user_id, amount, payment_method, payment_status)
        VALUES (?, ?, ?, ?, 'PENDING')
    ");
    $insertPayment->execute([
        $rideId,
        (int)$user['id'],
        $estimate['total_fare'],
        $paymentMethod,
    ]);

    $updateDriver = $pdo->prepare("UPDATE drivers SET status = 'BOOKED' WHERE id = ?");
    $updateDriver->execute([(int)$chosenDriver['id']]);

    $pdo->commit();

    if ($requestToken !== '') {
        $_SESSION['processed_booking_tokens'][$requestToken] = $rideId;
        if (count($_SESSION['processed_booking_tokens']) > 20) {
            array_shift($_SESSION['processed_booking_tokens']);
        }
    }

    jsonResponse([
        'success'   => true,
        'message'   => 'Ride confirmed! Your driver is on the way.',
        'ride_id'   => $rideId,
        'ride_code' => $rideCode,
        'redirect'  => 'payment.php?ride_id=' . $rideId,
    ], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'message' => 'Could not complete your booking. Please try again.'], 500);
}
