<?php
// api/reports.php  –  Generate and fetch reports
require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db     = getDB();

// ---- GET: summary stats for report generation ----
if ($method === 'GET' && $action === 'summary') {
    $type      = $_GET['type']   ?? 'medication';
    $startDate = $_GET['start']  ?? date('Y-m-01');
    $endDate   = $_GET['end']    ?? date('Y-m-t');

    if ($type === 'medication') {
        // Active residents & caregivers
        $activeRes = $db->query("SELECT COUNT(*) FROM residents WHERE status='Active'")->fetchColumn();
        $activeCg  = $db->query("SELECT COUNT(*) FROM users WHERE role='CAREGIVER'")->fetchColumn();
        $totalMissed = $db->prepare("SELECT COUNT(*) FROM medication_logs WHERE status='MISSED' AND DATE(scheduled_datetime) BETWEEN ? AND ?");
        $totalMissed->execute([$startDate, $endDate]);
        $missedCount = $totalMissed->fetchColumn();

        // Missed per resident
        $st = $db->prepare("
            SELECT res_u.full_name AS resident_name, COUNT(*) AS missed_count
            FROM medication_logs ml
            JOIN residents r ON r.resident_id = ml.resident_id
            JOIN users res_u ON res_u.user_id = r.user_id
            WHERE ml.status = 'MISSED' AND DATE(ml.scheduled_datetime) BETWEEN ? AND ?
            GROUP BY ml.resident_id
            ORDER BY missed_count DESC
        ");
        $st->execute([$startDate, $endDate]);
        $perResident = $st->fetchAll();

        jsonResponse([
            'active_residents'  => $activeRes,
            'active_caregivers' => $activeCg,
            'total_missed'      => $missedCount,
            'per_resident'      => $perResident,
        ]);
    } else {
        // Health irregularities
        $st = $db->prepare("
            SELECT res_u.full_name AS resident_name,
                   SUM(CASE WHEN FIND_IN_SET('BP', COALESCE(hr.abnormal_flags,'')) > 0 THEN 1 ELSE 0 END) AS bp_count,
                   SUM(CASE WHEN FIND_IN_SET('BLOOD_SUGAR', COALESCE(hr.abnormal_flags,'')) > 0 THEN 1 ELSE 0 END) AS sugar_count,
                   SUM(CASE WHEN FIND_IN_SET('HEART_RATE', COALESCE(hr.abnormal_flags,'')) > 0 THEN 1 ELSE 0 END) AS hr_count,
                   SUM(CASE WHEN FIND_IN_SET('TEMPERATURE', COALESCE(hr.abnormal_flags,'')) > 0 THEN 1 ELSE 0 END) AS temp_count
            FROM health_records hr
            JOIN residents r ON r.resident_id = hr.resident_id
            JOIN users res_u ON res_u.user_id = r.user_id
            WHERE DATE(hr.recorded_at) BETWEEN ? AND ?
            GROUP BY hr.resident_id
            ORDER BY (bp_count + sugar_count + hr_count + temp_count) DESC
        ");
        $st->execute([$startDate, $endDate]);
        jsonResponse(['records' => $st->fetchAll()]);
    }
}

// ---- POST: save a generated report record ----
$body = json_decode(file_get_contents('php://input'), true) ?? [];

if ($method === 'POST' && $action === 'save') {
    $generatedBy = intval($body['generated_by'] ?? 0);
    $reportType  = $body['report_type']  ?? 'MEDICATION_SUMMARY';
    $period      = $body['report_period']?? 'MONTHLY';
    $start       = $body['start_date']   ?? date('Y-m-01');
    $end         = $body['end_date']     ?? date('Y-m-t');
    $summary     = $body['summary']      ?? null;
    $residentId  = isset($body['resident_id']) ? intval($body['resident_id']) : null;

    $st = $db->prepare("INSERT INTO reports (generated_by, resident_id, report_type, report_period, start_date, end_date, summary) VALUES (?,?,?,?,?,?,?)");
    $st->execute([$generatedBy, $residentId, $reportType, $period, $start, $end, $summary]);
    successResponse(['report_id' => $db->lastInsertId()]);
}

errorResponse('Unknown action.', 404);
