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
        SELECT p.id AS payment_id, p.ride_id, p.amount, p.payment_method, p.payment_status,
               p.transaction_ref, p.paid_at, p.created_at AS payment_created_at,
               r.ride_code, r.pickup_address, r.drop_address, r.distance_km,
               r.pickup_eta_mins, r.trip_duration_mins, r.base_fare, r.distance_fare,
               r.vehicle_surcharge, r.total_fare, r.status AS ride_status, r.created_at AS ride_created_at,
               d.name AS driver_name, d.vehicle_model, d.vehicle_type, d.vehicle_number, d.rating AS driver_rating
        FROM payments p
        INNER JOIN rides r ON r.id = p.ride_id
        INNER JOIN drivers d ON d.id = r.driver_id
        WHERE p.ride_id = ? AND p.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$rideId, (int)$user['id']]);
    $payment = $stmt->fetch();

    if (!$payment) {
        jsonResponse(['success' => false, 'message' => 'Payment record not found.'], 404);
    }

    jsonResponse(['success' => true, 'payment' => $payment]);
}

if ($method !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$input = getRequestInput();
if (!verifyCsrfToken($input['csrf_token'] ?? null)) {
    jsonResponse(['success' => false, 'message' => 'Your session expired. Please refresh and try again.'], 403);
}

$rideId = (int)($input['ride_id'] ?? 0);
if ($rideId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Valid ride ID is required.'], 422);
}

$requestedMethod = trim((string)($input['payment_method'] ?? ''));

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT p.id AS payment_id, p.ride_id, p.amount, p.payment_method, p.payment_status,
               p.transaction_ref, p.paid_at,
               r.ride_code, r.driver_id, r.status AS ride_status,
               r.pickup_address, r.drop_address, r.distance_km, r.trip_duration_mins,
               r.base_fare, r.distance_fare, r.vehicle_surcharge, r.total_fare, r.created_at AS ride_created_at,
               d.name AS driver_name, d.vehicle_model, d.vehicle_number
        FROM payments p
        INNER JOIN rides r ON r.id = p.ride_id
        INNER JOIN drivers d ON d.id = r.driver_id
        WHERE p.ride_id = ? AND p.user_id = ?
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->execute([$rideId, (int)$user['id']]);
    $record = $stmt->fetch();

    if (!$record) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => 'Payment record not found.'], 404);
    }

    if ($record['ride_status'] === 'CANCELLED') {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => 'Cannot complete payment for a cancelled ride.'], 409);
    }

    if ($record['payment_status'] === 'PAID') {
        $pdo->commit();
        jsonResponse([
            'success' => true,
            'message' => 'Payment has already been completed.',
            'receipt' => [
                'ride_id'         => (int)$record['ride_id'],
                'ride_code'       => $record['ride_code'],
                'amount'          => (float)$record['amount'],
                'payment_method'  => $record['payment_method'],
                'payment_status'  => 'PAID',
                'transaction_ref' => $record['transaction_ref'],
                'paid_at'         => $record['paid_at'],
                'pickup_address'  => $record['pickup_address'],
                'drop_address'    => $record['drop_address'],
                'driver_name'     => $record['driver_name'],
                'vehicle_model'   => $record['vehicle_model'],
                'vehicle_number'  => $record['vehicle_number'],
            ],
        ]);
    }

    $finalMethod = in_array($requestedMethod, ['DEMO_ONLINE', 'CASH'], true)
        ? $requestedMethod
        : $record['payment_method'];

    $txnRef = 'RNPAY' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));

    $updPay = $pdo->prepare("
        UPDATE payments
        SET payment_status = 'PAID',
            payment_method = ?,
            transaction_ref = ?,
            paid_at = NOW()
        WHERE id = ?
    ");
    $updPay->execute([$finalMethod, $txnRef, (int)$record['payment_id']]);

    $updRide = $pdo->prepare("
        UPDATE rides
        SET status = 'COMPLETED',
            completed_at = NOW()
        WHERE id = ?
    ");
    $updRide->execute([$rideId]);

    $updDriver = $pdo->prepare("
        UPDATE drivers
        SET status = 'AVAILABLE',
            total_trips = total_trips + 1
        WHERE id = ?
    ");
    $updDriver->execute([(int)$record['driver_id']]);

    $pdo->commit();

    $paidStmt = $pdo->prepare('SELECT paid_at FROM payments WHERE id = ? LIMIT 1');
    $paidStmt->execute([(int)$record['payment_id']]);
    $paidAt = $paidStmt->fetchColumn() ?: date('Y-m-d H:i:s');

    jsonResponse([
        'success' => true,
        'message' => 'Demo payment completed successfully.',
        'receipt' => [
            'ride_id'         => $rideId,
            'ride_code'       => $record['ride_code'],
            'amount'          => (float)$record['amount'],
            'payment_method'  => $finalMethod,
            'payment_status'  => 'PAID',
            'transaction_ref' => $txnRef,
            'paid_at'         => $paidAt,
            'pickup_address'  => $record['pickup_address'],
            'drop_address'    => $record['drop_address'],
            'driver_name'     => $record['driver_name'],
            'vehicle_model'   => $record['vehicle_model'],
            'vehicle_number'  => $record['vehicle_number'],
        ],
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'message' => 'Unable to process demo payment right now.'], 500);
}
