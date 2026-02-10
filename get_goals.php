<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

$user_id = (int)($_POST["user_id"] ?? 0);
if ($user_id <= 0) { echo json_encode(["status"=>"error"]); exit; }

try {
  $stmt = $pdo->prepare("SELECT * FROM goals WHERE user_id=? ORDER BY updated_at DESC LIMIT 1");
  $stmt->execute([$user_id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$row) {
    echo json_encode(["status"=>"error","message"=>"No goal"]);
    exit;
  }

  echo json_encode([
    "status"=>"success",
    "daily_activity_target" => (int)$row["daily_activity_target"],
    "daily_calories_target" => (int)$row["daily_calories_target"],
    "start_date" => $row["start_date"],
    "end_date" => $row["end_date"],
    "latitude" => $row["latitude"],
    "longitude" => $row["longitude"],
    "city" => $row["city"],
    "country" => $row["country"],
    "address_line" => $row["address_line"]
  ]);
} catch (PDOException $e) {
  echo json_encode(["status"=>"error","message"=>"Server error"]);
}
