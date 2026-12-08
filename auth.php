<?php
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $user = getCurrentUser();
    jsonResponse([
        'success'       => true,
        'authenticated' => $user !== null,
        'user'          => $user,
        'csrf_token'    => getCsrfToken(),
    ]);
}

if ($method !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$input = getRequestInput();
$action = trim((string)($input['action'] ?? ''));

$pdo = getDB();

if ($action === 'register') {
    $fullName = trim((string)($input['full_name'] ?? ''));
    $mobile = preg_replace('/\D+/', '', (string)($input['mobile'] ?? ''));
    $email = trim((string)($input['email'] ?? ''));
    $password = (string)($input['password'] ?? '');
    $confirmPassword = (string)($input['confirm_password'] ?? '');

    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 80) {
        jsonResponse(['success' => false, 'message' => 'Please enter your full name (2–80 characters).'], 422);
    }
    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        jsonResponse(['success' => false, 'message' => 'Please enter a valid 10-digit Indian mobile number.'], 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'Please enter a valid email address.'], 422);
    }
    if (strlen($password) < 6) {
        jsonResponse(['success' => false, 'message' => 'Password must be at least 6 characters long.'], 422);
    }
    if ($confirmPassword !== '' && $password !== $confirmPassword) {
        jsonResponse(['success' => false, 'message' => 'Passwords do not match.'], 422);
    }

    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE mobile = ? LIMIT 1');
    $checkStmt->execute([$mobile]);
    if ($checkStmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'An account with this mobile number already exists. Please log in.'], 409);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $insertStmt = $pdo->prepare('INSERT INTO users (full_name, mobile, email, password_hash) VALUES (?, ?, ?, ?)');
    $insertStmt->execute([$fullName, $mobile, $email !== '' ? $email : null, $passwordHash]);

    $userId = (int)$pdo->lastInsertId();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $fullName;
    $_SESSION['user_mobile'] = $mobile;
    getCsrfToken();

    jsonResponse([
        'success'  => true,
        'message'  => 'Account created successfully! Welcome to RideNow.',
        'redirect' => 'home.php',
        'user'     => [
            'id'        => $userId,
            'full_name' => $fullName,
            'mobile'    => $mobile,
            'email'     => $email !== '' ? $email : null,
        ],
    ], 201);
}

if ($action === 'login') {
    $mobile = preg_replace('/\D+/', '', (string)($input['mobile'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        jsonResponse(['success' => false, 'message' => 'Please enter a valid 10-digit mobile number.'], 422);
    }
    if ($password === '') {
        jsonResponse(['success' => false, 'message' => 'Please enter your password.'], 422);
    }

    $stmt = $pdo->prepare('SELECT id, full_name, mobile, email, password_hash FROM users WHERE mobile = ? LIMIT 1');
    $stmt->execute([$mobile]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid mobile number or password.'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_mobile'] = $user['mobile'];
    getCsrfToken();

    jsonResponse([
        'success'  => true,
        'message'  => 'Welcome back, ' . $user['full_name'] . '!',
        'redirect' => 'home.php',
        'user'     => [
            'id'        => (int)$user['id'],
            'full_name' => $user['full_name'],
            'mobile'    => $user['mobile'],
            'email'     => $user['email'],
        ],
    ]);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'Logged out successfully.', 'redirect' => 'login.php']);
}

jsonResponse(['success' => false, 'message' => 'Invalid authentication action.'], 400);
