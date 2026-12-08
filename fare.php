<?php
require_once __DIR__ . '/config.php';

requireLoginApi();
$pdo = getDB();

$input = ($_SERVER['REQUEST_METHOD'] === 'POST') ? getRequestInput() : $_GET;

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
    jsonResponse([
        'success' => false,
        'message' => 'Please select both pickup and drop locations.'
    ], 422);
}

$sameId = ($pickup['id'] !== null && $drop['id'] !== null && $pickup['id'] === $drop['id']);
$straightDist = haversineKm($pickup['latitude'], $pickup['longitude'], $drop['latitude'], $drop['longitude']);

if ($sameId || $straightDist < 0.25) {
    jsonResponse([
        'success' => false,
        'message' => 'Pickup and drop locations must be different.'
    ], 422);
}

$ranked = getRankedAvailableDrivers($pdo, $pickup, $drop, 'recommended');
$recommendedDriver = $ranked['drivers'][0] ?? null;

$surcharge = $recommendedDriver ? (float)$recommendedDriver['vehicle_surcharge'] : 0.0;
$estimate = calculateTripEstimate(
    $pickup['latitude'],
    $pickup['longitude'],
    $drop['latitude'],
    $drop['longitude'],
    $surcharge
);

jsonResponse([
    'success'            => true,
    'pickup'             => $pickup,
    'drop'               => $drop,
    'distance_km'        => $estimate['distance_km'],
    'trip_duration_mins' => $estimate['trip_duration_mins'],
    'arrival_time_text'  => $estimate['arrival_time_text'],
    'base_fare'          => $estimate['base_fare'],
    'per_km_rate'        => $estimate['per_km_rate'],
    'distance_fare'      => $estimate['distance_fare'],
    'vehicle_surcharge'  => $estimate['vehicle_surcharge'],
    'total_fare'         => $estimate['total_fare'],
    'available_count'    => count($ranked['drivers']),
    'recommended_driver' => $recommendedDriver,
]);
