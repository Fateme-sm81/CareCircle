<?php
// api/users.php  –  CRUD for users, residents, caregivers, family
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db     = getDB();

// =====================================================================
//  GET  actions
// =====================================================================

// GET ?action=list  – all users (with optional role filter)
if ($method === 'GET' && $action === 'list') {
    $role   = $_GET['role'] ?? 'ALL';
    $search = '%' . ($_GET['search'] ?? '') . '%';
    if ($role === 'ALL') {
        $st = $db->prepare("SELECT user_id, role, full_name, email, phone, created_at FROM users WHERE full_name LIKE ? ORDER BY created_at DESC");
        $st->execute([$search]);
    } else {
        $st = $db->prepare("SELECT user_id, role, full_name, email, phone, created_at FROM users WHERE role = ? AND full_name LIKE ? ORDER BY created_at DESC");
        $st->execute([$role, $search]);
    }
    jsonResponse($st->fetchAll());
}

// GET ?action=residents  – all residents with user info
if ($method === 'GET' && $action === 'residents') {
    $st = $db->query("
        SELECT r.resident_id, r.phn, r.date_of_birth, r.room_number,
               r.emergency_phone, r.status,
               u.user_id, u.full_name, u.email, u.phone
        FROM residents r
        JOIN users u ON u.user_id = r.user_id
        WHERE r.status = 'Active'
        ORDER BY u.full_name
    ");
    jsonResponse($st->fetchAll());
}

// GET ?action=caregivers  – all caregivers
if ($method === 'GET' && $action === 'caregivers') {
    $st = $db->query("SELECT user_id, full_name, email, phone FROM users WHERE role='CAREGIVER' ORDER BY full_name");
    jsonResponse($st->fetchAll());
}

// GET ?action=pending_family  – family links awaiting approval
if ($method === 'GET' && $action === 'pending_family') {
    $st = $db->query("
        SELECT fl.link_id, fl.relationship, fl.account_status, fl.requested_at,
               u.full_name AS family_name, u.email AS family_email,
               res_u.full_name AS resident_name, fl.resident_id
        FROM family_links fl
        JOIN users u ON u.user_id = fl.family_user_id
        JOIN residents r ON r.resident_id = fl.resident_id
        JOIN users res_u ON res_u.user_id = r.user_id
        WHERE fl.account_status = 'PENDING'
        ORDER BY fl.requested_at DESC
    ");
    jsonResponse($st->fetchAll());
}

// =====================================================================
//  POST  actions
// =====================================================================

$body = json_decode(file_get_contents('php://input'), true) ?? [];

// POST ?action=create_resident
if ($method === 'POST' && $action === 'create_resident') {
    $name      = trim($body['full_name']      ?? '');
    $email     = trim($body['email']          ?? '');
    $phone     = trim($body['phone']          ?? '');
    $password  = trim($body['password']       ?? '123');
    $phn       = trim($body['phn']            ?? '');
    $dob       = $body['date_of_birth']       ?? null;
    $room      = trim($body['room_number']    ?? '');
    $emergency = trim($body['emergency_phone']?? '');

    if (!$name || !$phn || !$emergency) {
        errorResponse('Name, PHN, and Emergency Phone are required.');
    }

    $db->beginTransaction();
    try {
        $st = $db->prepare("INSERT INTO users (role, full_name, email, phone, password_hash) VALUES ('RESIDENT',?,?,?,?)");
        $st->execute([$name, $email ?: null, $phone ?: null, $password]);
        $userId = $db->lastInsertId();

        $st = $db->prepare("INSERT INTO residents (user_id, phn, date_of_birth, room_number, emergency_phone) VALUES (?,?,?,?,?)");
        $st->execute([$userId, $phn, $dob ?: null, $room ?: null, $emergency]);
        $residentId = $db->lastInsertId();

        $db->commit();
        successResponse(['user_id' => $userId, 'resident_id' => $residentId]);
    } catch (\Throwable $e) {
        $db->rollBack();
        errorResponse('Could not create resident: ' . $e->getMessage());
    }
}

// POST ?action=create_caregiver
if ($method === 'POST' && $action === 'create_caregiver') {
    $name     = trim($body['full_name'] ?? '');
    $email    = trim($body['email']    ?? '');
    $phone    = trim($body['phone']    ?? '');
    $password = trim($body['password'] ?? '123');

    if (!$name || !$email) {
        errorResponse('Name and email are required.');
    }

    try {
        $st = $db->prepare("INSERT INTO users (role, full_name, email, phone, password_hash) VALUES ('CAREGIVER',?,?,?,?)");
        $st->execute([$name, $email, $phone ?: null, $password]);
        successResponse(['user_id' => $db->lastInsertId()]);
    } catch (\Throwable $e) {
        errorResponse('Could not create caregiver: ' . $e->getMessage());
    }
}

// POST ?action=update_user
if ($method === 'POST' && $action === 'update_user') {
    $uid   = intval($body['user_id']   ?? 0);
    $name  = trim($body['full_name']   ?? '');
    $email = trim($body['email']       ?? '');
    $phone = trim($body['phone']       ?? '');
    if (!$uid || !$name) { errorResponse('user_id and full_name required.'); }

    $st = $db->prepare("UPDATE users SET full_name=?, email=?, phone=? WHERE user_id=?");
    $st->execute([$name, $email ?: null, $phone ?: null, $uid]);
    successResponse();
}

// POST ?action=delete_user
if ($method === 'POST' && $action === 'delete_user') {
    $uid = intval($body['user_id'] ?? 0);
    if (!$uid) { errorResponse('user_id required.'); }

    // Soft-delete residents; hard-delete caregivers / family
    $st = $db->prepare("SELECT role FROM users WHERE user_id=?");
    $st->execute([$uid]);
    $user = $st->fetch();
    if (!$user) { errorResponse('User not found.', 404); }

    $db->beginTransaction();
    try {
        if ($user['role'] === 'RESIDENT') {
            // Get resident_id first
            $rs = $db->prepare("SELECT resident_id FROM residents WHERE user_id=?");
            $rs->execute([$uid]);
            $resident = $rs->fetch();
            if ($resident) {
                $rid = $resident['resident_id'];
                // Delete all related records in correct order
                $db->prepare("DELETE FROM ai_insights WHERE resident_id=?")->execute([$rid]);
                $db->prepare("DELETE FROM self_reports WHERE resident_id=?")->execute([$rid]);
                $db->prepare("DELETE FROM medication_logs WHERE resident_id=?")->execute([$rid]);
                $db->prepare("DELETE FROM medications WHERE resident_id=?")->execute([$rid]);
                $db->prepare("DELETE FROM health_records WHERE resident_id=?")->execute([$rid]);
                $db->prepare("DELETE FROM resident_baselines WHERE resident_id=?")->execute([$rid]);
                $db->prepare("DELETE FROM caregiver_assignments WHERE resident_id=?")->execute([$rid]);
                $db->prepare("DELETE FROM family_links WHERE resident_id=?")->execute([$rid]);
                $db->prepare("DELETE FROM reports WHERE resident_id=?")->execute([$rid]);
                $db->prepare("DELETE FROM residents WHERE resident_id=?")->execute([$rid]);
            }
            $db->prepare("DELETE FROM users WHERE user_id=?")->execute([$uid]);
        } else {
            $db->prepare("DELETE FROM caregiver_assignments WHERE caregiver_user_id=?")->execute([$uid]);
            $db->prepare("DELETE FROM family_links WHERE family_user_id=?")->execute([$uid]);
            $db->prepare("DELETE FROM users WHERE user_id=?")->execute([$uid]);
        }
        $db->commit();
        successResponse();
    } catch (\Throwable $e) {
        $db->rollBack();
        errorResponse($e->getMessage());
    }
}

// POST ?action=approve_family  /  reject_family
if ($method === 'POST' && ($action === 'approve_family' || $action === 'reject_family')) {
    $linkId    = intval($body['link_id']    ?? 0);
    $adminId   = intval($body['approved_by']?? 1);
    $newStatus = $action === 'approve_family' ? 'APPROVED' : 'REJECTED';
    if (!$linkId) { errorResponse('link_id required.'); }

    $st = $db->prepare("UPDATE family_links SET account_status=?, approved_by=?, approved_at=NOW() WHERE link_id=?");
    $st->execute([$newStatus, $adminId, $linkId]);
    successResponse();
}

errorResponse('Unknown action.', 404);