<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

$user_id = isset($_POST["user_id"]) ? (int)$_POST["user_id"] : 0;
$name = trim($_POST["name"] ?? "");
$default_met = trim($_POST["default_met"] ?? "");
$field_keys_json = trim($_POST["field_keys_json"] ?? "[]");

if ($user_id <= 0 || $name === "") {
    echo json_encode(["success" => false, "message" => "Missing user_id or name"]);
    exit;
}

$met = is_numeric($default_met) ? (float)$default_met : 6.0;
if ($met < 0.5 || $met > 30) $met = 6.0;

$allowedKeys = ["distance_km","avg_speed_kmh","steps","laps","jumps","avg_bpm","breaks","resistance"];

// validate field_keys_json
$decoded = json_decode($field_keys_json, true);
if (!is_array($decoded)) $decoded = [];
$filtered = [];
foreach ($decoded as $k) {
    if (in_array($k, $allowedKeys, true)) $filtered[] = $k;
}
$field_keys_json = json_encode(array_values(array_unique($filtered)));

try {
    $stmt = $pdo->prepare("
        INSERT INTO activity_types
        (name, is_featured, sort_order, created_by_user_id, default_met, field_keys_json, created_at)
        VALUES (?, 0, 0, ?, ?, ?, NOW())
    ");
    $stmt->execute([$name, $user_id, $met, $field_keys_json]);

    echo json_encode([
        "success" => true,
        "message" => "Added",
        "type_id" => (int)$pdo->lastInsertId()
    ]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Server error"]);
}
