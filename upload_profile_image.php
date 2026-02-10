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
if($user_id <= 0){
  echo json_encode(["status"=>"error","message"=>"Missing user_id"]);
  exit;
}

if(!isset($_FILES["image"]) || $_FILES["image"]["error"] !== UPLOAD_ERR_OK){
  echo json_encode(["status"=>"error","message"=>"No image uploaded"]);
  exit;
}

$allowed = ["image/jpeg"=>"jpg", "image/png"=>"png", "image/webp"=>"webp"];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $_FILES["image"]["tmp_name"]);
finfo_close($finfo);

if(!isset($allowed[$mime])){
  echo json_encode(["status"=>"error","message"=>"Only JPG/PNG/WEBP allowed"]);
  exit;
}

$ext = $allowed[$mime];

// save folder
$dir = __DIR__ . "/uploads/profile";
if(!is_dir($dir)){
  mkdir($dir, 0777, true);
}

$filename = "u_" . $user_id . "_" . time() . "_" . rand(1000,9999) . "." . $ext;
$path = $dir . "/" . $filename;

if(!move_uploaded_file($_FILES["image"]["tmp_name"], $path)){
  echo json_encode(["status"=>"error","message"=>"Upload move failed"]);
  exit;
}

// save relative path to DB
$relative = "uploads/profile/" . $filename;
$up = $conn->prepare("UPDATE users SET profile_image=? WHERE id=?");
$up->bind_param("si", $relative, $user_id);
$up->execute();

echo json_encode([
  "status"=>"success",
  "profile_image"=>$relative
]);
