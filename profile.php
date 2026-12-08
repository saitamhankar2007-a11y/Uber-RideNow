<?php
require_once __DIR__ . '/config.php';

$user = requireLoginApi();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT r.id, r.ride_code, r.pickup_address, r.drop_address,
               r.distance_km, r.pickup_eta_mins, r.trip_duration_mins,
               r.base_fare, r.distance_fare, r.vehicle_surcharge, r.total_fare,
               r.status AS ride_status, r.created_at, r.completed_at,
               d.name AS driver_name, d.avatar AS driver_avatar,
               d.vehicle_model, d.vehicle_type, d.vehicle_number, d.rating AS driver_rating,
               p.payment_method, p.payment_status, p.transaction_ref, p.paid_at
        FROM rides r
        INNER JOIN drivers d ON d.id = r.driver_id
        INNER JOIN payments p ON p.ride_id = r.id
        WHERE r.user_id = ?
        ORDER BY r.created_at DESC, r.id DESC
    ");
    $stmt->execute([(int)$user['id']]);
    $rides = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'user'    => $user,
        'rides'   => $rides,
    ]);
}

if ($method !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$input = getRequestInput();
if (!verifyCsrfToken($input['csrf_token'] ?? null)) {
    jsonResponse(['success' => false, 'message' => 'Your session expired. Please refresh and try again.'], 403);
}

$action = trim((string)($input['action'] ?? 'update_profile'));

if ($action === 'update_profile') {
    $fullName = trim((string)($input['full_name'] ?? ''));
    $mobile = preg_replace('/\D+/', '', (string)($input['mobile'] ?? ''));
    $email = trim((string)($input['email'] ?? ''));

    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 80) {
        jsonResponse(['success' => false, 'message' => 'Full name must be between 2 and 80 characters.'], 422);
    }
    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        jsonResponse(['success' => false, 'message' => 'Please enter a valid 10-digit mobile number.'], 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'Please enter a valid email address.'], 422);
    }

    $dupStmt = $pdo->prepare('SELECT id FROM users WHERE mobile = ? AND id <> ? LIMIT 1');
    $dupStmt->execute([$mobile, (int)$user['id']]);
    if ($dupStmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'This mobile number is already registered to another account.'], 409);
    }

    $upd = $pdo->prepare('UPDATE users SET full_name = ?, mobile = ?, email = ? WHERE id = ?');
    $upd->execute([$fullName, $mobile, $email !== '' ? $email : null, (int)$user['id']]);

    $_SESSION['user_name'] = $fullName;
    $_SESSION['user_mobile'] = $mobile;

    jsonResponse([
        'success' => true,
        'message' => 'Profile updated successfully.',
        'user'    => [
            'id'        => (int)$user['id'],
            'full_name' => $fullName,
            'mobile'    => $mobile,
            'email'     => $email !== '' ? $email : null,
        ],
    ]);
}

if ($action === 'change_password') {
    $currentPassword = (string)($input['current_password'] ?? '');
    $newPassword = (string)($input['new_password'] ?? '');
    $confirmPassword = (string)($input['confirm_password'] ?? '');

    if ($currentPassword === '' || strlen($newPassword) < 6) {
        jsonResponse(['success' => false, 'message' => 'New password must be at least 6 characters long.'], 422);
    }
    if ($newPassword !== $confirmPassword) {
        jsonResponse(['success' => false, 'message' => 'New passwords do not match.'], 422);
    }

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$user['id']]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($currentPassword, (string)$hash)) {
        jsonResponse(['success' => false, 'message' => 'Current password is incorrect.'], 401);
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, (int)$user['id']]);

    jsonResponse(['success' => true, 'message' => 'Password updated successfully.']);
}

jsonResponse(['success' => false, 'message' => 'Invalid profile action.'], 400);
