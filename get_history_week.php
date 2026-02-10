<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once 'config.php';

$user_id    = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
$start_date = $_POST['start_date'] ?? "";
$end_date   = $_POST['end_date'] ?? "";

if ($user_id <= 0 || $start_date === "" || $end_date === "") {
  echo json_encode(["success"=>false,"message"=>"Missing user_id/start_date/end_date"]);
  exit;
}

/* ---------- 1) Chart (count per day: activity + workout) ---------- */
$sqlChart = "
SELECT d, SUM(cnt) AS total
FROM (
  SELECT log_date AS d, COUNT(*) AS cnt
  FROM activity_logs
  WHERE user_id=? AND log_date BETWEEN ? AND ?
  GROUP BY log_date

  UNION ALL

  SELECT DATE(created_at) AS d, COUNT(*) AS cnt
  FROM workout_data
  WHERE user_id=? AND DATE(created_at) BETWEEN ? AND ?
  GROUP BY DATE(created_at)
) x
GROUP BY d
";

$stmt = $conn->prepare($sqlChart);
if (!$stmt) {
  echo json_encode(["success"=>false,"message"=>"Prepare failed: ".$conn->error]);
  exit;
}

$stmt->bind_param("ississ", $user_id, $start_date, $end_date, $user_id, $start_date, $end_date);
$stmt->execute();
$res = $stmt->get_result();

$map = [];
while ($row = $res->fetch_assoc()) {
  $map[$row["d"]] = (int)$row["total"];
}
$stmt->close();

// Build chart day-by-day
$chart = [];
$dt  = new DateTime($start_date);
$end = new DateTime($end_date);

while ($dt <= $end) {
  $d = $dt->format("Y-m-d");
  $chart[] = [
    "date"  => $d,
    "label" => $dt->format("D"),
    "value" => isset($map[$d]) ? (int)$map[$d] : 0
  ];
  $dt->modify("+1 day");
}

/* ---------- 2) Activities list ---------- */
$sqlAct = "
SELECT al.id, al.log_date, at.name, al.duration_min, al.start_time, al.end_time
FROM activity_logs al
JOIN activity_types at ON at.id = al.activity_type_id
WHERE al.user_id=? AND al.log_date BETWEEN ? AND ?
ORDER BY al.log_date DESC, al.start_time DESC
LIMIT 200
";

$stmt = $conn->prepare($sqlAct);
if (!$stmt) {
  echo json_encode(["success"=>false,"message"=>"Prepare failed: ".$conn->error]);
  exit;
}
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$res = $stmt->get_result();

$activities = [];
while ($row = $res->fetch_assoc()) {
  $dur = (int)($row["duration_min"] ?? 0);
  $start = $row["start_time"] ?? "";
  $endT  = $row["end_time"] ?? "";

  $activities[] = [
    "id" => (int)$row["id"],
    "type" => "activity",
    "date" => $row["log_date"],
    "title" => $row["name"],
    "subtitle" => trim("$dur min  $start-$endT"),
    "start_time" => $start,
    "end_time" => $endT,
    "duration_minutes" => $dur
  ];
}
$stmt->close();

/* ---------- 3) Workouts list ---------- */
$sqlW = "
SELECT wd.id, DATE(wd.created_at) AS wdate, wt.name,
       wd.duration_minutes, wd.start_time, wd.end_time,
       wd.intensity, wd.reps, wd.weight_lifted, wd.notes
FROM workout_data wd
JOIN workout_types wt ON wt.id = wd.workout_type_id
WHERE wd.user_id=? AND DATE(wd.created_at) BETWEEN ? AND ?
ORDER BY wd.created_at DESC
LIMIT 200
";

$stmt = $conn->prepare($sqlW);
if (!$stmt) {
  echo json_encode(["success"=>false,"message"=>"Prepare failed: ".$conn->error]);
  exit;
}
$stmt->bind_param("iss", $user_id, $start_date, $end_date);
$stmt->execute();
$res = $stmt->get_result();

$workouts = [];
while ($row = $res->fetch_assoc()) {
  $dur = (int)($row["duration_minutes"] ?? 0);
  $start = $row["start_time"] ?? "";
  $endT  = $row["end_time"] ?? "";

  $workouts[] = [
    "id" => (int)$row["id"],
    "type" => "workout",
    "date" => $row["wdate"],
    "title" => $row["name"],
    "subtitle" => trim("$dur min  $start-$endT"),
    "start_time" => $start,
    "end_time" => $endT,
    "duration_minutes" => $dur,
    "intensity" => (int)($row["intensity"] ?? 0),
    "reps" => (int)($row["reps"] ?? 0),
    "weight_lifted" => $row["weight_lifted"] ?? "",
    "notes" => $row["notes"] ?? ""
  ];
}
$stmt->close();

echo json_encode([
  "success" => true,
  "start_date" => $start_date,
  "end_date" => $end_date,
  "chart" => $chart,
  "activities" => $activities,
  "workouts" => $workouts
]);

$conn->close();
