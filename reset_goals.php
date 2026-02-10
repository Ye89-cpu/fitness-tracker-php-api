<?php
header('Content-Type: application/json; charset=utf-8');

$DB_HOST = "127.0.0.1";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "fitness_tracker_mobile";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    echo json_encode(["status"=>"error","message"=>"DB connection failed"]);
    exit;
}
$conn->set_charset("utf8mb4");

$user_id = intval($_POST["user_id"] ?? 0);
if ($user_id <= 0) {
    echo json_encode(["status"=>"error","message"=>"Missing user_id"]);
    exit;
}

/**
 * CHANGE THIS if your table is different
 * Example: user_goals, goals_table, etc.
 */
$table = "goals";

// Option A: delete goal row
$sql = "DELETE FROM $table WHERE user_id = ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(["status"=>"error","message"=>"Prepare failed"]);
    exit;
}

$stmt->bind_param("i", $user_id);
$ok = $stmt->execute();

if (!$ok) {
    echo json_encode(["status"=>"error","message"=>"Reset failed"]);
    exit;
}

echo json_encode(["status"=>"success","message"=>"Goal reset"]);
