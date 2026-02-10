<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

$user_id = isset($_POST["user_id"]) ? (int)$_POST["user_id"] : 0;
$activity_type_id = isset($_POST["activity_type_id"]) ? (int)$_POST["activity_type_id"] : 0;

$log_date = trim($_POST["log_date"] ?? "");
$start_time = trim($_POST["start_time"] ?? "");
$end_time = trim($_POST["end_time"] ?? "");

$duration_min = isset($_POST["duration_min"]) ? (int)$_POST["duration_min"] : 0;
$calories_burned = trim($_POST["calories_burned"] ?? "0");
$details_json = trim($_POST["details_json"] ?? "[]");

if ($user_id <= 0 || $activity_type_id <= 0) {
    echo json_encode(["success" => false, "message" => "Missing user_id or activity_type_id"]);
    exit;
}

if ($log_date === "" || $duration_min <= 0) {
    echo json_encode(["success" => false, "message" => "Missing log_date or duration"]);
    exit;
}

if ($duration_min > 24 * 60) {
    echo json_encode(["success" => false, "message" => "Duration too large"]);
    exit;
}

$cal = is_numeric($calories_burned) ? (float)$calories_burned : 0.0;

try {
    // ✅ type ownership check (system OR this user)
    $stmt = $pdo->prepare("
        SELECT id, name, created_by_user_id, field_keys_json
        FROM activity_types
        WHERE id = ?
          AND (created_by_user_id IS NULL OR created_by_user_id = ?)
        LIMIT 1
    ");
    $stmt->execute([$activity_type_id, $user_id]);
    $typeRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$typeRow) {
        echo json_encode(["success" => false, "message" => "Activity type not allowed"]);
        exit;
    }

    $allowedKeys = ["distance_km","avg_speed_kmh","steps","laps","jumps","avg_bpm","breaks","resistance"];

    // details_json validate
    $decoded = json_decode($details_json, true);
    if (!is_array($decoded)) $decoded = [];

    // key list to accept for this type (if empty -> accept only safe defaults by name)
    $typeKeys = json_decode($typeRow["field_keys_json"] ?? "[]", true);
    if (!is_array($typeKeys)) $typeKeys = [];

    // If system(default) and no keys stored, fallback by name
    $nameLower = strtolower($typeRow["name"]);
    if (empty($typeKeys) && $typeRow["created_by_user_id"] === null) {
        if ($nameLower === "running") $typeKeys = ["distance_km","avg_speed_kmh","avg_bpm","steps"];
        else if ($nameLower === "walking") $typeKeys = ["distance_km","steps","avg_bpm"];
        else if ($nameLower === "cycling") $typeKeys = ["distance_km","avg_speed_kmh","avg_bpm","resistance"];
        else $typeKeys = ["avg_bpm"];
    }

    // filter + range validate
    $clean = [];
    foreach ($decoded as $item) {
        $key = $item["key"] ?? "";
        $val = $item["value"] ?? "";

        if (!in_array($key, $allowedKeys, true)) continue;
        if (!in_array($key, $typeKeys, true)) continue;

        if ($val === "" || !is_numeric($val)) continue;
        $num = (float)$val;

        // ✅ Human reasonable range
        $ok = true;
        switch ($key) {
            case "distance_km":    $ok = ($num >= 0.1 && $num <= 200); break;
            case "avg_speed_kmh":  $ok = ($num >= 1 && $num <= 60); break;
            case "steps":          $ok = ($num >= 0 && $num <= 200000); break;
            case "laps":           $ok = ($num >= 0 && $num <= 5000); break;
            case "jumps":          $ok = ($num >= 0 && $num <= 50000); break;
            case "avg_bpm":        $ok = ($num >= 40 && $num <= 220); break;
            case "breaks":         $ok = ($num >= 0 && $num <= 500); break;
            case "resistance":     $ok = ($num >= 0 && $num <= 20); break;
        }
        if (!$ok) {
            echo json_encode(["success" => false, "message" => "Invalid input: $key"]);
            exit;
        }

        $clean[] = [
            "key" => $key,
            "value" => $num,
            "unit" => $item["unit"] ?? ""
        ];
    }

    $details_json = json_encode($clean);

    $stmt = $pdo->prepare("
        INSERT INTO activity_logs
        (user_id, activity_type_id, log_date, start_time, end_time, duration_min, calories_burned, details_json, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $user_id,
        $activity_type_id,
        $log_date,
        ($start_time === "" ? null : $start_time),
        ($end_time === "" ? null : $end_time),
        $duration_min,
        $cal,
        $details_json
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Saved",
        "log_id" => (int)$pdo->lastInsertId()
    ]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Server error"]);
}
