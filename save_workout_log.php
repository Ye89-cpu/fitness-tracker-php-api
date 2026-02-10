<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

/*
Expected POST (from your comment):
user_id (int)
workout_type_id (int)
start_time (HH:mm or HH:mm:ss)
end_time (HH:mm or HH:mm:ss)
duration_minutes (int)
intensity (int)
reps (int)
weight_lifted (nullable numeric)
notes (string)
*/

$user_id         = isset($_POST["user_id"]) ? (int)$_POST["user_id"] : 0;
$workout_type_id = isset($_POST["workout_type_id"]) ? (int)$_POST["workout_type_id"] : 0;

$start_time      = trim($_POST["start_time"] ?? "");
$end_time        = trim($_POST["end_time"] ?? "");

$duration_minutes = isset($_POST["duration_minutes"]) ? (int)$_POST["duration_minutes"] : 0;
$intensity        = isset($_POST["intensity"]) ? (int)$_POST["intensity"] : 0;
$reps             = isset($_POST["reps"]) ? (int)$_POST["reps"] : 0;

$weight_lifted_raw = trim($_POST["weight_lifted"] ?? "");
$notes             = trim($_POST["notes"] ?? "");

// Basic validation
if ($user_id <= 0 || $workout_type_id <= 0) {
    echo json_encode(["success" => false, "message" => "Missing user_id or workout_type_id"]);
    exit;
}
if ($start_time === "" || $end_time === "") {
    echo json_encode(["success" => false, "message" => "Missing start_time or end_time"]);
    exit;
}
if ($duration_minutes <= 0) {
    echo json_encode(["success" => false, "message" => "duration_minutes must be > 0"]);
    exit;
}

// weight_lifted nullable numeric
$weight_lifted = null;
if ($weight_lifted_raw !== "") {
    if (!is_numeric($weight_lifted_raw)) {
        echo json_encode(["success" => false, "message" => "weight_lifted must be numeric"]);
        exit;
    }
    $weight_lifted = (float)$weight_lifted_raw;
}

try {
    // ✅ Use your actual table name here (from your screenshot: workout_data)
    $stmt = $pdo->prepare("
        INSERT INTO workout_data
        (user_id, workout_type_id, start_time, end_time, duration_minutes, intensity, reps, weight_lifted, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $user_id,
        $workout_type_id,
        $start_time,
        $end_time,
        $duration_minutes,
        $intensity,
        $reps,
        $weight_lifted, // null allowed
        $notes
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Workout saved",
        "workout_log_id" => (int)$pdo->lastInsertId()
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Server error"
        // "error" => $e->getMessage() // uncomment for debugging only
    ]);
}
