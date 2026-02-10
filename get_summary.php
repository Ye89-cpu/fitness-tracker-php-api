<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

$user_id = isset($_POST["user_id"]) ? (int)$_POST["user_id"] : 0;
$start_date = trim($_POST["start_date"] ?? "");
$end_date = trim($_POST["end_date"] ?? "");

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Missing user_id"]);
    exit;
}
if ($start_date === "" || $end_date === "") {
    echo json_encode(["status" => "error", "message" => "Missing start_date or end_date"]);
    exit;
}

try {
    // 1) calories from activity_logs
    $stmt1 = $pdo->prepare("
        SELECT
            COALESCE(SUM(calories_burned), 0) AS burned_calories,
            COUNT(*) AS activity_count
        FROM activity_logs
        WHERE user_id = ?
          AND log_date BETWEEN ? AND ?
    ");
    $stmt1->execute([$user_id, $start_date, $end_date]);
    $a = $stmt1->fetch(PDO::FETCH_ASSOC);

    $burned = (int)round((float)$a["burned_calories"]);
    $activity_count = (int)$a["activity_count"];

    // 2) workouts count (table: workout_data)
    // If workout_data doesn't have created_at, tell me its date column name.
    $workout_count = 0;
    try {
        $stmt2 = $pdo->prepare("
            SELECT COUNT(*) AS workout_count
            FROM workout_data
            WHERE user_id = ?
              AND DATE(created_at) BETWEEN ? AND ?
        ");
        $stmt2->execute([$user_id, $start_date, $end_date]);
        $w = $stmt2->fetch(PDO::FETCH_ASSOC);
        $workout_count = (int)$w["workout_count"];
    } catch (PDOException $e2) {
        // If workout_data has no created_at, keep workouts as 0 (no crash)
        $workout_count = 0;
    }

    $finished_activity = $activity_count + $workout_count;

    echo json_encode([
        "status" => "success",
        "burned_calories" => $burned,
        "finished_activity" => $finished_activity,
        "activity_logs" => $activity_count,
        "workout_logs" => $workout_count
    ]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Server error"]);
}
