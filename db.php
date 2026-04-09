<?php
// ============================================================
//  db.php  –  Database connection for Care Circle
// ============================================================

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');          
define('DB_NAME', 'care_circle');
define('DB_USER', 'root');
define('DB_PASS', '');              

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

// ---- Helpers ----

function jsonResponse(mixed $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function errorResponse(string $msg, int $status = 400): void {
    jsonResponse(['success' => false, 'error' => $msg], $status);
}

function successResponse(mixed $data = []): void {
    jsonResponse(array_merge(['success' => true], (array)$data));
}

// Allow cross-origin requests from the same server (dev convenience)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
