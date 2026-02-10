<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(["success"=>false,"message"=>"POST only"]);
  exit;
}

$type    = $_POST['type'] ?? "";
$id      = isset($_POST['id']) ? intval($_POST['id']) : 0;
$user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

$start_time = $_POST['start_time'] ?? null;
$end_time   = $_POST['end_time'] ?? null;

// duration key from client
$duration   = $_POST['duration_minutes'] ?? null;  // workout_data
if ($duration === null) $duration = $_POST['duration_min'] ?? null; // activity_logs (optional)

$intensity  = $_POST['intensity'] ?? null;
$reps       = $_POST['reps'] ?? null;
$weight     = $_POST['weight_lifted'] ?? null;
$notes      = $_POST['notes'] ?? "";

if ($id <= 0 || $user_id <= 0 || ($type !== "activity" && $type !== "workout")) {
  echo json_encode(["success"=>false,"message"=>"Missing/invalid type/id/user_id"]);
  exit;
}

$duration  = ($duration === null || $duration === "") ? null : intval($duration);
$intensity = ($intensity === null || $intensity === "") ? null : intval($intensity);
$reps      = ($reps === null || $reps === "") ? null : intval($reps);

$weight = ($weight === null || $weight === "") ? null : floatval($weight);
if ($notes === null) $notes = "";

if ($type === "activity") {

  // activity_logs: start_time, end_time, duration_min
  $sql = "UPDATE activity_logs
          SET start_time=?, end_time=?, duration_min=?
          WHERE id=? AND user_id=?";
  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    echo json_encode(["success"=>false,"message"=>"Prepare failed: ".$conn->error]);
    exit;
  }

  $stmt->bind_param("ssiii", $start_time, $end_time, $duration, $id, $user_id);

} else {

  // workout_data: start_time, end_time, duration_minutes, intensity, reps, weight_lifted, notes
  $sql = "UPDATE workout_data
          SET start_time=?, end_time=?, duration_minutes=?, intensity=?, reps=?, weight_lifted=?, notes=?
          WHERE id=? AND user_id=?";
  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    echo json_encode(["success"=>false,"message"=>"Prepare failed: ".$conn->error]);
    exit;
  }

  // ✅ CORRECT TYPES:
  // start_time(s), end_time(s), duration(i), intensity(i), reps(i), weight(d), notes(s), id(i), user_id(i)
  $stmt->bind_param(
    "ssiiidsii",
    $start_time,
    $end_time,
    $duration,
    $intensity,
    $reps,
    $weight,
    $notes,
    $id,
    $user_id
  );
}

if ($stmt->execute()) {
  echo json_encode(["success"=>true,"message"=>"Updated"]);
} else {
  echo json_encode(["success"=>false,"message"=>"Update failed: ".$stmt->error]);
}

$stmt->close();
$conn->close();
