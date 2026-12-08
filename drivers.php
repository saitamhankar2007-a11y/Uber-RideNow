<?php
require_once __DIR__ . '/config.php';

requireLoginApi();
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
    jsonResponse([
        'success' => false,
        'message' => 'Pickup and drop locations are required to view nearby drivers.'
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

$allowedModes = ['recommended', 'nearest', 'highest_rated', 'lowest_fare', 'manual'];
$mode = trim((string)($_GET['mode'] ?? 'recommended'));
if (!in_array($mode, $allowedModes, true)) {
    $mode = 'recommended';
}

$ranked = getRankedAvailableDrivers($pdo, $pickup, $drop, $mode);

jsonResponse([
    'success'        => true,
    'mode'           => $mode,
    'pickup'         => $pickup,
    'drop'           => $drop,
    'recommended_id' => $ranked['recommended_id'],
    'count'          => count($ranked['drivers']),
    'drivers'        => $ranked['drivers'],
]);
