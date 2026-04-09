<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/db.php';
$db = getDB();

try {
    // 1. Check if we find ANY missed logs for today first
    $dateCheck = date("Y-m-d"); // Today's date in YYYY-MM-DD format 
    $st = $db->prepare("SELECT COUNT(*) FROM medication_logs WHERE status = 'MISSED' AND DATE(scheduled_datetime) = ?");
    $st->execute([$dateCheck]);
    $count = $st->fetchColumn();
    
    echo "DEBUG: Found $count missed logs in medication_logs for $dateCheck.<br>";

    if ($count > 0) {
        $query = "SELECT * FROM medication_logs WHERE status = 'MISSED' AND DATE(scheduled_datetime) = ?";
        $st = $db->prepare($query);
        $st->execute([$dateCheck]);
        $logs = $st->fetchAll();

        foreach ($logs as $log) {
            echo "Attempting to insert Log ID: " . $log['log_id'] . "... ";

            $ins = $db->prepare("
                INSERT INTO email_logs 
                (caregiver_id, resident_id, medication_id, status, scheduled_at) 
                VALUES (?, ?, ?, ?, ?)
            ");

            $success = $ins->execute([
                $log['caregiver_user_id'], 
                $log['resident_id'], 
                $log['medication_id'], 
                'MISSED', 
                $log['scheduled_datetime']
            ]);

            if ($success) {
                echo "<span style='color:green;'>SUCCESS</span><br>";
            } else {
                echo "<span style='color:red;'>FAILED</span> - Error: " . implode(" ", $ins->errorInfo()) . "<br>";
            }
        }
    }
} catch (Exception $e) {
    echo "CRITICAL ERROR: " . $e->getMessage();
}