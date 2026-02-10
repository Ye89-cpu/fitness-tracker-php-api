<?php
header('Content-Type: application/json; charset=utf-8');

$DB_HOST="127.0.0.1";
$DB_USER="root";
$DB_PASS="";
$DB_NAME="fitness_tracker_mobile";

$conn = new mysqli($DB_HOST,$DB_USER,$DB_PASS,$DB_NAME);
if($conn->connect_error){
  echo json_encode(["status"=>"error","message"=>"DB connection failed"]);
  exit;
}
$conn->set_charset("utf8mb4");

$user_id = intval($_POST["user_id"] ?? 0);
$old_password = $_POST["old_password"] ?? "";
$new_password = $_POST["new_password"] ?? "";

if($user_id <= 0){
  echo json_encode(["status"=>"error","message"=>"Missing user_id"]);
  exit;
}
if($old_password === "" || $new_password === ""){
  echo json_encode(["status"=>"error","message"=>"Old/New password required"]);
  exit;
}
if(strlen($new_password) < 6){
  echo json_encode(["status"=>"error","message"=>"New password must be at least 6 characters"]);
  exit;
}

$stmt = $conn->prepare("SELECT password_hash FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows === 0){
  echo json_encode(["status"=>"error","message"=>"User not found"]);
  exit;
}

$row = $res->fetch_assoc();
$hash = $row["password_hash"];

if(!password_verify($old_password, $hash)){
  echo json_encode(["status"=>"error","message"=>"Old password is wrong"]);
  exit;
}

$new_hash = password_hash($new_password, PASSWORD_BCRYPT);
$up = $conn->prepare("UPDATE users SET password_hash=? WHERE id=?");
$up->bind_param("si",$new_hash,$user_id);

if(!$up->execute()){
  echo json_encode(["status"=>"error","message"=>"Password update failed"]);
  exit;
}

echo json_encode(["status"=>"success"]);
