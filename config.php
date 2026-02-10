<?php
// config.php
// NOTE: Some endpoints in this project use PDO ($pdo) and others use mysqli ($conn).
// This file intentionally initializes BOTH to prevent "Undefined variable $pdo" errors
// and to keep responses JSON-only (no HTML warnings in Android).

// --- DB credentials ---
$host = "localhost";
$user = "root";
$pass = "";
$db   = "fitness_tracker_mobile";

// --- mysqli connection (used by get_history_week.php, update/delete_history_item.php, etc.) ---
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["success" => false, "message" => "DB connect failed: " . $conn->connect_error]);
    exit;
}
$conn->set_charset("utf8mb4");

// --- PDO connection (used by login/register/goals/types/logs, etc.) ---
try {
    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["success" => false, "message" => "DB connect failed"]);
    exit;
}
