<?php
// api/assignments.php  –  Caregiver assignments
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db     = getDB();

if ($method === 'GET' && $action === 'list') {
    $st = $db->query("
        SELECT ca.assignment_id, ca.assigned_zone, ca.current_task, ca.shift, ca.status, ca.assigned_date,
               u.full_name AS caregiver_name,
               res_u.full_name AS resident_name, ca.resident_id
        FROM caregiver_assignments ca
        JOIN users u ON u.user_id = ca.caregiver_user_id
        JOIN residents r ON r.resident_id = ca.resident_id
        JOIN users res_u ON res_u.user_id = r.user_id
        ORDER BY ca.assigned_date DESC
    ");
    jsonResponse($st->fetchAll());
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];

if ($method === 'POST' && $action === 'assign') {
    $cgId       = intval($body['caregiver_user_id'] ?? 0);
    $residentId = intval($body['resident_id']       ?? 0);
    $shift      = trim($body['shift']               ?? '');
    $zone       = trim($body['assigned_zone']       ?? '');
    if (!$cgId || !$residentId || !$shift) { errorResponse('caregiver_user_id, resident_id, shift required.'); }

    $st = $db->prepare("INSERT INTO caregiver_assignments (caregiver_user_id, resident_id, assigned_zone, shift, assigned_date) VALUES (?,?,?,?,CURDATE())");
    $st->execute([$cgId, $residentId, $zone ?: null, $shift]);
    successResponse(['assignment_id' => $db->lastInsertId()]);
}

if ($method === 'POST' && $action === 'remove') {
    $id = intval($body['assignment_id'] ?? 0);
    if (!$id) { errorResponse('assignment_id required.'); }
    $db->prepare("DELETE FROM caregiver_assignments WHERE assignment_id=?")->execute([$id]);
    successResponse();
}

errorResponse('Unknown action.', 404);
