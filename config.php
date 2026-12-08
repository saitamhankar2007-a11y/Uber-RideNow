<?php
/**
 * RideNow — Core Configuration, Database Connection & Internal Services
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400 * 7,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

// Database credentials (XAMPP default)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'ridenow_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Consistent pricing constants (INR)
define('BASE_FARE_INR', 50.00);
define('PER_KM_RATE_INR', 14.00);
define('ROAD_DISTANCE_FACTOR', 1.25);
define('CITY_AVG_SPEED_KMPH', 24.0);
define('DRIVER_APPROACH_SPEED_KMPH', 22.0);

/**
 * Returns a shared PDO instance.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
            jsonResponse([
                'success' => false,
                'message' => 'Service is temporarily unavailable. Please ensure the database is running.'
            ], 500);
        }
        http_response_code(500);
        exit('Unable to connect to RideNow service. Please verify database setup.');
    }

    return $pdo;
}

/**
 * Sends a clean JSON HTTP response and terminates execution.
 */
function jsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Reads JSON body or POST form input.
 */
function getRequestInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '{}', true);
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}

/**
 * Returns CSRF token for the active session.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies CSRF token from header or payload.
 */
function verifyCsrfToken(?string $token = null): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $candidate = $token ?: ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
    return $sessionToken !== '' && $candidate !== '' && hash_equals($sessionToken, $candidate);
}

/**
 * Checks if user is authenticated.
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']) && is_numeric($_SESSION['user_id']);
}

/**
 * Returns authenticated user record or null.
 */
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, full_name, mobile, email, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_mobile']);
        $cachedUser = null;
        return null;
    }

    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_mobile'] = $user['mobile'];
    $cachedUser = $user;
    return $user;
}

/**
 * Enforces login on HTML pages.
 */
function requireLoginPage(): array
{
    $user = getCurrentUser();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

/**
 * Enforces login on API endpoints.
 */
function requireLoginApi(): array
{
    $user = getCurrentUser();
    if (!$user) {
        jsonResponse([
            'success' => false,
            'message' => 'Please sign in to continue.'
        ], 401);
    }
    return $user;
}

/**
 * Escapes HTML output safely.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Computes great-circle distance in km between two lat/lng points.
 */
function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earthRadiusKm = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLng / 2) * sin($dLng / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earthRadiusKm * $c;
}

/**
 * Computes deterministic route distance, duration, and base fare breakdown.
 */
function calculateTripEstimate(float $pickupLat, float $pickupLng, float $dropLat, float $dropLng, float $vehicleSurcharge = 0.0): array
{
    $straightKm = haversineKm($pickupLat, $pickupLng, $dropLat, $dropLng);
    $routeKm = max(1.2, round($straightKm * ROAD_DISTANCE_FACTOR, 2));
    $durationMins = max(5, (int)ceil(($routeKm / CITY_AVG_SPEED_KMPH) * 60));

    $baseFare = BASE_FARE_INR;
    $distanceFare = round($routeKm * PER_KM_RATE_INR, 2);
    $surcharge = round(max(0.0, $vehicleSurcharge), 2);
    $totalFare = round($baseFare + $distanceFare + $surcharge, 2);

    $arrivalTimestamp = time() + ($durationMins * 60);

    return [
        'distance_km'        => $routeKm,
        'trip_duration_mins' => $durationMins,
        'arrival_time_text'  => date('g:i A', $arrivalTimestamp),
        'base_fare'          => $baseFare,
        'per_km_rate'        => PER_KM_RATE_INR,
        'distance_fare'      => $distanceFare,
        'vehicle_surcharge'  => $surcharge,
        'total_fare'         => $totalFare,
    ];
}

/**
 * Computes deterministic driver pickup distance & ETA to pickup point.
 */
function calculateDriverPickupMetrics(float $driverLat, float $driverLng, float $pickupLat, float $pickupLng): array
{
    $straightKm = haversineKm($driverLat, $driverLng, $pickupLat, $pickupLng);
    $approachKm = max(0.4, round($straightKm * 1.15, 2));
    $etaMins = max(2, (int)ceil(($approachKm / DRIVER_APPROACH_SPEED_KMPH) * 60));

    return [
        'distance_from_pickup_km' => $approachKm,
        'pickup_eta_mins'         => $etaMins,
    ];
}

/**
 * Internal priority queue ordered by shortest pickup ETA, then shortest distance, then highest rating.
 */
class DriverPriorityQueue extends SplMinHeap
{
    protected function compare($value1, $value2): int
    {
        if ($value1['pickup_eta_mins'] !== $value2['pickup_eta_mins']) {
            return $value2['pickup_eta_mins'] <=> $value1['pickup_eta_mins'];
        }
        if ($value1['distance_from_pickup_km'] !== $value2['distance_from_pickup_km']) {
            return $value2['distance_from_pickup_km'] <=> $value1['distance_from_pickup_km'];
        }
        return $value1['rating'] <=> $value2['rating'];
    }
}

/**
 * Resolves pickup/drop location by ID or validates custom GPS coordinates.
 */
function resolveLocation(PDO $pdo, $locationId, ?string $customLabel = null, $lat = null, $lng = null): ?array
{
    if (!empty($locationId) && is_numeric($locationId)) {
        $stmt = $pdo->prepare('SELECT id, name, area, city, address, latitude, longitude FROM locations WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$locationId]);
        $row = $stmt->fetch();
        if ($row) {
            return [
                'id'        => (int)$row['id'],
                'name'      => $row['name'],
                'area'      => $row['area'],
                'address'   => $row['name'] . ', ' . $row['area'] . ', ' . $row['city'],
                'latitude'  => (float)$row['latitude'],
                'longitude' => (float)$row['longitude'],
            ];
        }
    }

    if (is_numeric($lat) && is_numeric($lng)) {
        $latF = (float)$lat;
        $lngF = (float)$lng;
        if ($latF >= -90 && $latF <= 90 && $lngF >= -180 && $lngF <= 180) {
            $label = trim((string)$customLabel);
            if ($label === '') {
                $label = 'Current Location, Pune';
            }
            return [
                'id'        => null,
                'name'      => $label,
                'area'      => 'Pune',
                'address'   => $label,
                'latitude'  => $latF,
                'longitude' => $lngF,
            ];
        }
    }

    return null;
}

/**
 * Ranks available drivers for a given pickup and drop coordinate pair.
 */
function getRankedAvailableDrivers(PDO $pdo, array $pickup, array $drop, string $sortMode = 'recommended'): array
{
    $stmt = $pdo->query("
        SELECT d.id, d.name, d.phone, d.avatar, d.vehicle_model, d.vehicle_type,
               d.vehicle_number, d.rating, d.total_trips, d.location_id,
               d.latitude, d.longitude, d.fare_surcharge, d.status,
               l.name AS hub_name
        FROM drivers d
        LEFT JOIN locations l ON l.id = d.location_id
        WHERE d.status = 'AVAILABLE'
    ");
    $rows = $stmt->fetchAll();

    if (!$rows) {
        return ['recommended_id' => null, 'drivers' => []];
    }

    // Spatial bucket & priority queue evaluation
    $pq = new DriverPriorityQueue();
    $enriched = [];

    foreach ($rows as $row) {
        $pickupMetrics = calculateDriverPickupMetrics(
            (float)$row['latitude'],
            (float)$row['longitude'],
            $pickup['latitude'],
            $pickup['longitude']
        );

        $fareEstimate = calculateTripEstimate(
            $pickup['latitude'],
            $pickup['longitude'],
            $drop['latitude'],
            $drop['longitude'],
            (float)$row['fare_surcharge']
        );

        $driverItem = [
            'id'                      => (int)$row['id'],
            'name'                    => $row['name'],
            'avatar'                  => $row['avatar'],
            'vehicle_model'           => $row['vehicle_model'],
            'vehicle_type'            => $row['vehicle_type'],
            'vehicle_number'          => $row['vehicle_number'],
            'rating'                  => (float)$row['rating'],
            'total_trips'             => (int)$row['total_trips'],
            'hub_name'                => $row['hub_name'] ?? 'Pune',
            'latitude'                => (float)$row['latitude'],
            'longitude'               => (float)$row['longitude'],
            'status'                  => $row['status'],
            'distance_from_pickup_km' => $pickupMetrics['distance_from_pickup_km'],
            'pickup_eta_mins'         => $pickupMetrics['pickup_eta_mins'],
            'trip_distance_km'        => $fareEstimate['distance_km'],
            'trip_duration_mins'      => $fareEstimate['trip_duration_mins'],
            'base_fare'               => $fareEstimate['base_fare'],
            'distance_fare'           => $fareEstimate['distance_fare'],
            'vehicle_surcharge'       => $fareEstimate['vehicle_surcharge'],
            'estimated_fare'          => $fareEstimate['total_fare'],
            'is_recommended'          => false,
        ];

        $pq->insert($driverItem);
        $enriched[$driverItem['id']] = $driverItem;
    }

    $recommended = $pq->top();
    $recommendedId = $recommended ? $recommended['id'] : null;

    if ($recommendedId !== null && isset($enriched[$recommendedId])) {
        $enriched[$recommendedId]['is_recommended'] = true;
    }

    $list = array_values($enriched);

    switch ($sortMode) {
        case 'highest_rated':
            usort($list, static function (array $a, array $b): int {
                if ($b['rating'] !== $a['rating']) {
                    return $b['rating'] <=> $a['rating'];
                }
                return $a['pickup_eta_mins'] <=> $b['pickup_eta_mins'];
            });
            break;

        case 'lowest_fare':
            usort($list, static function (array $a, array $b): int {
                if ($a['estimated_fare'] !== $b['estimated_fare']) {
                    return $a['estimated_fare'] <=> $b['estimated_fare'];
                }
                return $a['pickup_eta_mins'] <=> $b['pickup_eta_mins'];
            });
            break;

        case 'nearest':
        case 'recommended':
        case 'manual':
        default:
            $sorted = [];
            while (!$pq->isEmpty()) {
                $item = $pq->extract();
                $item['is_recommended'] = ($item['id'] === $recommendedId);
                $sorted[] = $item;
            }
            $list = $sorted;
            break;
    }

    return [
        'recommended_id' => $recommendedId,
        'drivers'        => $list,
    ];
}
