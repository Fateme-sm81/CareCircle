<?php
// api/medications.php  –  Medications & medication logs
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db     = getDB();

// ---- GET: list medications for a resident ----
if ($method === 'GET' && $action === 'list') {
    $residentId = intval($_GET['resident_id'] ?? 0);
    if (!$residentId) { errorResponse('resident_id required.'); }

    $st = $db->prepare("SELECT * FROM medications WHERE resident_id=? ORDER BY scheduled_time");
    $st->execute([$residentId]);
    $meds = $st->fetchAll();

    // Attach today's log status to each med
    foreach ($meds as &$med) {
        $ls = $db->prepare("SELECT status, given_datetime FROM medication_logs WHERE medication_id=? ORDER BY log_id DESC LIMIT 1");
        $ls->execute([$med['medication_id']]);
        $log = $ls->fetch();
        $med['today_status']   = $log ? $log['status']       : 'PENDING';
        $med['given_datetime'] = $log ? $log['given_datetime']: null;
    }
    unset($med);
    jsonResponse($meds);
}

// ---- GET: medication log for a resident ----
if ($method === 'GET' && $action === 'logs') {
    $residentId = intval($_GET['resident_id'] ?? 0);
    if (!$residentId) { errorResponse('resident_id required.'); }
    $st = $db->prepare("
        SELECT ml.*, m.medication_name, m.dosage, u.full_name AS caregiver_name
        FROM medication_logs ml
        JOIN medications m ON m.medication_id = ml.medication_id
        JOIN users u ON u.user_id = ml.caregiver_user_id
        WHERE ml.resident_id=?
        ORDER BY ml.scheduled_datetime DESC
        LIMIT 100
    ");
    $st->execute([$residentId]);
    jsonResponse($st->fetchAll());
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];

// ---- POST: create medication(s) ----
if ($method === 'POST' && $action === 'create') {
    $residentId = intval($body['resident_id'] ?? 0);
    $meds       = $body['medications']        ?? [];   // array of med objects
    if (!$residentId || empty($meds)) { errorResponse('resident_id and medications[] required.'); }

    $inserted = [];
    foreach ($meds as $m) {
        $name  = trim($m['medication_name'] ?? '');
        $dose  = trim($m['dosage']          ?? '');
        $time  = trim($m['scheduled_time']  ?? '');
        $start = $m['start_date']           ?? null;
        $end   = $m['end_date']             ?? null;
        $instr = trim($m['instructions']    ?? '');
        if (!$name || !$dose || !$time) continue;

        $st = $db->prepare("INSERT INTO medications (resident_id, medication_name, dosage, scheduled_time, start_date, end_date, instructions) VALUES (?,?,?,?,?,?,?)");
        $st->execute([$residentId, $name, $dose, $time, $start ?: null, $end ?: null, $instr ?: null]);
        $inserted[] = $db->lastInsertId();
    }
    successResponse(['medication_ids' => $inserted]);
}

// ---- POST: update a medication ----
if ($method === 'POST' && $action === 'update') {
    $medId = intval($body['medication_id'] ?? 0);
    if (!$medId) { errorResponse('medication_id required.'); }
    $st = $db->prepare("UPDATE medications SET medication_name=?, dosage=?, scheduled_time=?, start_date=?, end_date=?, instructions=? WHERE medication_id=?");
    $st->execute([
        $body['medication_name'] ?? '',
        $body['dosage']          ?? '',
        $body['scheduled_time']  ?? '',
        $body['start_date']      ?: null,
        $body['end_date']        ?: null,
        $body['instructions']    ?: null,
        $medId,
    ]);
    successResponse();
}

// ---- POST: delete a medication ----
if ($method === 'POST' && $action === 'delete') {
    $medId = intval($body['medication_id'] ?? 0);
    if (!$medId) { errorResponse('medication_id required.'); }
    $db->prepare("DELETE FROM medication_logs WHERE medication_id=?")->execute([$medId]);
    $db->prepare("DELETE FROM medications WHERE medication_id=?")->execute([$medId]);
    successResponse();
}

// ---- POST: mark medication as GIVEN or MISSED ----
if ($method === 'POST' && $action === 'log') {
    $medId       = intval($body['medication_id']    ?? 0);
    $caregiverId = intval($body['caregiver_user_id']?? 0);
    $residentId  = intval($body['resident_id']      ?? 0);
    $status      = $body['status']                  ?? 'GIVEN';   // GIVEN | MISSED
    $notes       = $body['notes']                   ?? null;
    $scheduled   = $body['scheduled_datetime']      ?? date('Y-m-d H:i:s');

    if (!$medId || !$caregiverId || !$residentId) {
        errorResponse('medication_id, caregiver_user_id, resident_id required.');
    }

    // Upsert today's log entry
    $check = $db->prepare("SELECT log_id FROM medication_logs WHERE medication_id=? AND DATE(scheduled_datetime)=CURDATE()");
    $check->execute([$medId]);
    $existing = $check->fetch();

    $givenAt = $status === 'GIVEN' ? date('Y-m-d H:i:s') : null;

    if ($existing) {
        $db->prepare("UPDATE medication_logs SET status=?, given_datetime=?, notes=? WHERE log_id=?")
           ->execute([$status, $givenAt, $notes, $existing['log_id']]);
        successResponse(['log_id' => $existing['log_id']]);
    } else {
        $db->prepare("INSERT INTO medication_logs (medication_id, caregiver_user_id, resident_id, scheduled_datetime, given_datetime, status, notes) VALUES (?,?,?,?,?,?,?)")
           ->execute([$medId, $caregiverId, $residentId, $scheduled, $givenAt, $status, $notes]);
        successResponse(['log_id' => $db->lastInsertId()]);
    }
}

errorResponse('Unknown action.', 404);