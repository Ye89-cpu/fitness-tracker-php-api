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

if ($id <= 0 || $user_id <= 0 || ($type !== "activity" && $type !== "workout")) {
  echo json_encode(["success"=>false,"message"=>"Missing/invalid type/id/user_id"]);
  exit;
}

$sql = ($type === "activity")
  ? "DELETE FROM activity_logs WHERE id=? AND user_id=?"
  : "DELETE FROM workout_data WHERE id=? AND user_id=?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
  echo json_encode(["success"=>false,"message"=>"Prepare failed: ".$conn->error]);
  exit;
}

$stmt->bind_param("ii", $id, $user_id);

if ($stmt->execute()) echo json_encode(["success"=>true,"message"=>"Deleted"]);
else echo json_encode(["success"=>false,"message"=>"Delete failed: ".$stmt->error]);

$stmt->close();
$conn->close();
