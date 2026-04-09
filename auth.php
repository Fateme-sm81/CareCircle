<?php
// api/auth.php  –  Login & session helpers
require_once __DIR__ . '/db.php';
session_start();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ---- LOGIN ----
if ($method === 'POST' && $action === 'login') {
    $body  = json_decode(file_get_contents('php://input'), true);
    $email = trim($body['email'] ?? '');
    $pass  = trim($body['password'] ?? '');

    if (!$email || !$pass) {
        errorResponse('Email and password required.');
    }

    $db  = getDB();
    $st  = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();

   
    if (!$user || $pass !== $user['password_hash']) {
        errorResponse('Invalid email or password.', 401);
    }

    // Store session
    $_SESSION['user_id']   = $user['user_id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];

    // Also return resident_id if the user is a resident
    $residentId = null;
    if ($user['role'] === 'RESIDENT') {
        $rs = $db->prepare("SELECT resident_id FROM residents WHERE user_id = ? LIMIT 1");
        $rs->execute([$user['user_id']]);
        $row = $rs->fetch();
        $residentId = $row ? $row['resident_id'] : null;
    }

    successResponse([
        'user_id'     => $user['user_id'],
        'role'        => $user['role'],
        'full_name'   => $user['full_name'],
        'email'       => $user['email'],
        'resident_id' => $residentId,
    ]);
}

// ---- LOGOUT ----
if ($method === 'POST' && $action === 'logout') {
    session_destroy();
    successResponse(['message' => 'Logged out.']);
}


if ($method === 'GET' && $action === 'whoami') {
    if (empty($_SESSION['user_id'])) {
        errorResponse('Not logged in.', 401);
    }
    successResponse([
        'user_id'   => $_SESSION['user_id'],
        'role'      => $_SESSION['role'],
        'full_name' => $_SESSION['full_name'],
    ]);
}

errorResponse('Unknown action.', 404);
