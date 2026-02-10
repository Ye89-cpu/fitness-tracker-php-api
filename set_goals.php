<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

$user_id = (int)($_POST["user_id"] ?? 0);
$daily_activity = (int)($_POST["daily_activity_target"] ?? 0);
$daily_calories = (int)($_POST["daily_calories_target"] ?? 0);
$start_date = trim($_POST["start_date"] ?? "");
$end_date = trim($_POST["end_date"] ?? "");

$lat = trim($_POST["latitude"] ?? "");
$lng = trim($_POST["longitude"] ?? "");
$city = trim($_POST["city"] ?? "");
$country = trim($_POST["country"] ?? "");
$address_line = trim($_POST["address_line"] ?? "");

$latVal = ($lat !== "" && is_numeric($lat)) ? (float)$lat : null;
$lngVal = ($lng !== "" && is_numeric($lng)) ? (float)$lng : null;

if ($user_id <= 0 || $start_date === "" || $end_date === "") {
  echo json_encode(["status"=>"error","message"=>"Missing user/date"]);
  exit;
}

try {
  // requires UNIQUE(user_id)
  $sql = "
    INSERT INTO goals
      (user_id, daily_activity_target, daily_calories_target, start_date, end_date,
       latitude, longitude, city, country, address_line, created_at, updated_at)
    VALUES
      (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ON DUPLICATE KEY UPDATE
      daily_activity_target = VALUES(daily_activity_target),
      daily_calories_target = VALUES(daily_calories_target),
      start_date = VALUES(start_date),
      end_date = VALUES(end_date),
      latitude = VALUES(latitude),
      longitude = VALUES(longitude),
      city = VALUES(city),
      country = VALUES(country),
      address_line = VALUES(address_line),
      updated_at = NOW()
  ";

  $stmt = $pdo->prepare($sql);
  $stmt->execute([
    $user_id, $daily_activity, $daily_calories, $start_date, $end_date,
    $latVal, $lngVal, $city, $country, $address_line
  ]);

  echo json_encode(["status"=>"success"]);
} catch (PDOException $e) {
  echo json_encode(["status"=>"error","message"=>"Server error"]);
}
