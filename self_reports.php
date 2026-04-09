<?php
// api/self_reports.php  –  Resident self-reports
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db     = getDB();

if ($method === 'GET' && $action === 'list') {
    $residentId = intval($_GET['resident_id'] ?? 0);
    if (!$residentId) { errorResponse('resident_id required.'); }
    $st = $db->prepare("SELECT * FROM self_reports WHERE resident_id=? ORDER BY created_at DESC LIMIT 30");
    $st->execute([$residentId]);
    jsonResponse($st->fetchAll());
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];

if ($method === 'POST' && $action === 'submit') {
    $residentId = intval($body['resident_id'] ?? 0);
    if (!$residentId) { errorResponse('resident_id required.'); }
    $st = $db->prepare("INSERT INTO self_reports (resident_id, mood, pain_level, appetite, notes) VALUES (?,?,?,?,?)");
    $st->execute([
        $residentId,
        $body['mood']        ?? null,
        isset($body['pain_level']) ? intval($body['pain_level']) : null,
        $body['appetite']    ?? null,
        $body['notes']       ?? null,
    ]);
    successResponse(['self_report_id' => $db->lastInsertId()]);
}

errorResponse('Unknown action.', 404);
