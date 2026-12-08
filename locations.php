<?php
require_once __DIR__ . '/config.php';

$pdo = getDB();
$query = trim((string)($_GET['q'] ?? ''));
$lat = $_GET['lat'] ?? null;
$lng = $_GET['lng'] ?? null;
$includeDrivers = ($_GET['include_drivers'] ?? '') === '1';

if (is_numeric($lat) && is_numeric($lng)) {
    // Find nearest Pune hub to user's GPS coordinates
    $latF = (float)$lat;
    $lngF = (float)$lng;
    $allLocs = $pdo->query('SELECT id, name, area, city, address, latitude, longitude FROM locations')->fetchAll();

    $nearest = null;
    $minDist = INF;
    foreach ($allLocs as $loc) {
        $dist = haversineKm($latF, $lngF, (float)$loc['latitude'], (float)$loc['longitude']);
        if ($dist < $minDist) {
            $minDist = $dist;
            $nearest = $loc;
        }
    }

    // If user is within Pune metro area (< 35 km from a hub), snap label cleanly or use custom coordinates
    $withinPune = $minDist <= 35.0;
    jsonResponse([
        'success'          => true,
        'within_service'   => $withinPune,
        'nearest_location' => $nearest ? [
            'id'        => (int)$nearest['id'],
            'name'      => $nearest['name'],
            'area'      => $nearest['area'],
            'address'   => $nearest['address'],
            'latitude'  => (float)$nearest['latitude'],
            'longitude' => (float)$nearest['longitude'],
            'distance_km' => round($minDist, 2),
        ] : null,
        'custom_label' => $nearest
            ? 'Current Location (Near ' . $nearest['name'] . ', Pune)'
            : 'Current Location, Pune',
    ]);
}

if ($query !== '') {
    $like = '%' . $query . '%';
    $stmt = $pdo->prepare('
        SELECT id, name, area, city, address, latitude, longitude, is_popular
        FROM locations
        WHERE name LIKE ? OR area LIKE ? OR address LIKE ?
        ORDER BY is_popular DESC, name ASC
    ');
    $stmt->execute([$like, $like, $like]);
    $locations = $stmt->fetchAll();
} else {
    $locations = $pdo->query('
        SELECT id, name, area, city, address, latitude, longitude, is_popular
        FROM locations
        ORDER BY id ASC
    ')->fetchAll();
}

$formattedLocations = array_map(static function (array $loc): array {
    return [
        'id'        => (int)$loc['id'],
        'name'      => $loc['name'],
        'area'      => $loc['area'],
        'city'      => $loc['city'],
        'address'   => $loc['address'],
        'latitude'  => (float)$loc['latitude'],
        'longitude' => (float)$loc['longitude'],
    ];
}, $locations);

$response = [
    'success'   => true,
    'locations' => $formattedLocations,
];

if ($includeDrivers) {
    $driversStmt = $pdo->query("
        SELECT id, name, vehicle_model, vehicle_type, latitude, longitude
        FROM drivers
        WHERE status = 'AVAILABLE'
    ");
    $response['nearby_cars'] = array_map(static function (array $d): array {
        return [
            'id'            => (int)$d['id'],
            'name'          => $d['name'],
            'vehicle_model' => $d['vehicle_model'],
            'vehicle_type'  => $d['vehicle_type'],
            'latitude'      => (float)$d['latitude'],
            'longitude'     => (float)$d['longitude'],
        ];
    }, $driversStmt->fetchAll());
}

jsonResponse($response);
