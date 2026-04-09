<?php
// api/health.php  –  Health records & baselines
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db     = getDB();

// ---- GET: list records for a resident ----
if ($method === 'GET' && $action === 'list') {
    $residentId = intval($_GET['resident_id'] ?? 0);
    $date       = $_GET['date'] ?? null;
    if (!$residentId) { errorResponse('resident_id required.'); }

    $sql = "SELECT hr.*, u.full_name AS caregiver_name
            FROM health_records hr
            JOIN users u ON u.user_id = hr.caregiver_user_id
            WHERE hr.resident_id = ?";
    $params = [$residentId];
    if ($date) {
        $sql    .= " AND DATE(hr.recorded_at) = ?";
        $params[] = $date;
    }
    $sql .= " ORDER BY hr.recorded_at DESC";
    $st = $db->prepare($sql);
    $st->execute($params);
    jsonResponse($st->fetchAll());
}

// ---- GET: baseline for a resident ----
if ($method === 'GET' && $action === 'baseline') {
    $residentId = intval($_GET['resident_id'] ?? 0);
    if (!$residentId) { errorResponse('resident_id required.'); }
    $st = $db->prepare("SELECT * FROM resident_baselines WHERE resident_id=? ORDER BY baseline_updated_at DESC LIMIT 1");
    $st->execute([$residentId]);
    jsonResponse($st->fetch() ?: (object)[]);
}

// ---- POST: save / update a health record ----
$body = json_decode(file_get_contents('php://input'), true) ?? [];

if ($method === 'POST' && $action === 'save') {
    $residentId  = intval($body['resident_id']           ?? 0);
    $caregiverId = intval($body['caregiver_user_id']      ?? 0);
    $systolic    = $body['blood_pressure_systolic']       ?? null;
    $diastolic   = $body['blood_pressure_diastolic']      ?? null;
    $sugar       = $body['blood_sugar']                   ?? null;
    $temp        = $body['temperature']                   ?? null;
    $hr          = $body['heart_rate']                    ?? null;
    $mood        = $body['mood']                          ?? null;
    $activity    = $body['activity_level']                ?? null;
    $notes       = $body['notes']                         ?? null;
    $recordId    = intval($body['record_id']              ?? 0);

    if (!$residentId || !$caregiverId) {
        errorResponse('resident_id and caregiver_user_id required.');
    }

    // Simple abnormal flagging
    $flags  = [];
    $status = 'NORMAL';
    $bpAbnormal = false;
    if ($systolic  && ($systolic  > 140 || $systolic  < 90))  $bpAbnormal = true;
    if ($diastolic && ($diastolic > 90  || $diastolic < 60))  $bpAbnormal = true;
    if ($bpAbnormal) $flags[] = 'BP';
    if ($sugar     && ($sugar     > 140 || $sugar     < 70))  $flags[] = 'BLOOD_SUGAR';
    if ($temp      && ($temp      > 37.5 || $temp     < 36.0)) $flags[] = 'TEMPERATURE';
    if ($hr        && ($hr        > 100 || $hr        < 55))  $flags[] = 'HEART_RATE';
    if (count($flags) > 0) $status = 'ABNORMAL';
    if (count($flags) >= 3) $status = 'CRITICAL';

    $flagStr = implode(',', $flags) ?: null;

    if ($recordId) {
        // Update existing
        $st = $db->prepare("UPDATE health_records SET
            blood_pressure_systolic=?, blood_pressure_diastolic=?, blood_sugar=?,
            temperature=?, heart_rate=?, mood=?, activity_level=?, notes=?,
            overall_status=?, abnormal_flags=?
            WHERE record_id=? AND resident_id=?");
        $st->execute([$systolic, $diastolic, $sugar, $temp, $hr, $mood, $activity, $notes, $status, $flagStr, $recordId, $residentId]);
        successResponse(['record_id' => $recordId, 'overall_status' => $status, 'abnormal_flags' => $flagStr]);
    } else {
        // Insert new
        $st = $db->prepare("INSERT INTO health_records
            (resident_id, caregiver_user_id, blood_pressure_systolic, blood_pressure_diastolic,
             blood_sugar, temperature, heart_rate, mood, activity_level, notes, overall_status, abnormal_flags)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $st->execute([$residentId, $caregiverId, $systolic, $diastolic, $sugar, $temp, $hr, $mood, $activity, $notes, $status, $flagStr]);
        $newId = $db->lastInsertId();

        // Refresh baseline (last 7 records)
        _updateBaseline($db, $residentId);

        successResponse(['record_id' => $newId, 'overall_status' => $status, 'abnormal_flags' => $flagStr]);
    }
}

// ---- POST: delete a health record ----
if ($method === 'POST' && $action === 'delete') {
    $recordId   = intval($body['record_id']   ?? 0);
    $residentId = intval($body['resident_id'] ?? 0);
    if (!$recordId) { errorResponse('record_id required.'); }
    $st = $db->prepare("DELETE FROM health_records WHERE record_id=? AND resident_id=?");
    $st->execute([$recordId, $residentId]);
    _updateBaseline($db, $residentId);
    successResponse();
}

// ---- Helper: recompute baseline ----
function _updateBaseline(PDO $db, int $residentId): void {
    // 1. Calculate Averages
    $st = $db->prepare("
        SELECT AVG(blood_pressure_systolic) avg_s, AVG(blood_pressure_diastolic) avg_d,
               AVG(blood_sugar) avg_bs, AVG(temperature) avg_t, AVG(heart_rate) avg_hr
        FROM (SELECT blood_pressure_systolic, blood_pressure_diastolic, blood_sugar, temperature, heart_rate
              FROM health_records WHERE resident_id=? ORDER BY recorded_at DESC LIMIT 7) sub
    ");
    $st->execute([$residentId]);
    $avg = $st->fetch();

    // 2. Update/Get Baseline ID
    $check = $db->prepare("SELECT baseline_id FROM resident_baselines WHERE resident_id=?");
    $check->execute([$residentId]);
    $existing = $check->fetch();

    if ($existing) {
        $currentBaselineId = $existing['baseline_id'];
        $db->prepare("UPDATE resident_baselines SET avg_systolic_bp=?, avg_diastolic_bp=?, avg_blood_sugar=?, avg_temperature=?, avg_heart_rate=?, baseline_updated_at=NOW() WHERE resident_id=?")
           ->execute([$avg['avg_s'], $avg['avg_d'], $avg['avg_bs'], $avg['avg_t'], $avg['avg_hr'], $residentId]);
    } else {
        $db->prepare("INSERT INTO resident_baselines (resident_id, avg_systolic_bp, avg_diastolic_bp, avg_blood_sugar, avg_temperature, avg_heart_rate) VALUES (?,?,?,?,?,?)")
           ->execute([$residentId, $avg['avg_s'], $avg['avg_d'], $avg['avg_bs'], $avg['avg_t'], $avg['avg_hr']]);
        $currentBaselineId = $db->lastInsertId();
    }

    // 3. Get the Latest Record for Comparison
    $stNew = $db->prepare("SELECT blood_pressure_systolic, blood_sugar, temperature FROM health_records WHERE resident_id=? ORDER BY recorded_at DESC LIMIT 1");
    $stNew->execute([$residentId]);
    $latest = $stNew->fetch();

    if ($latest && $currentBaselineId) {
        $insights = [];

        // BLOOD SUGAR CHECK (20% spike)
        if ($avg['avg_bs'] > 0 && $latest['blood_sugar'] > ($avg['avg_bs'] * 1.20)) {
            $insights[] = "High Glucose: " . $latest['blood_sugar'] . " is 20% above baseline.";
        }

        // BLOOD PRESSURE CHECK (Systolic > 140 or 15% above baseline)
        if ($latest['blood_pressure_systolic'] > 140 || ($avg['avg_s'] > 0 && $latest['blood_pressure_systolic'] > ($avg['avg_s'] * 1.15))) {
            $insights[] = "Hypertension Alert: Systolic BP (" . $latest['blood_pressure_systolic'] . ") is elevated.";
        }

        // TEMPERATURE CHECK (Fever > 38.0°C or 2% above baseline)
        if ($latest['temperature'] > 38.0 || ($avg['avg_t'] > 0 && $latest['temperature'] > ($avg['avg_t'] * 1.02))) {
            $insights[] = "Fever Detected: Temp is " . $latest['temperature'] . "°C.";
        }

        // 4. INSERT INTO TABLE
        if (!empty($insights)) {
            $summary = implode(" | ", $insights);
            $ins = $db->prepare("INSERT INTO ai_insights (resident_id, baseline_id, trend_summary, risk_level, alert_needed) VALUES (?, ?, ?, 'HIGH', 1)");
            $ins->execute([$residentId, $currentBaselineId, $summary]);
        }
    }
}
errorResponse('Unknown action.', 404);