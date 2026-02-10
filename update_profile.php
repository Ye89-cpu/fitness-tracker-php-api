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
$full_name = trim($_POST["full_name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$gender = trim($_POST["gender"] ?? "");
$age = trim($_POST["age"] ?? "");
$weight_kg = trim($_POST["weight_kg"] ?? "");
$height_cm = trim($_POST["height_cm"] ?? "");

if($user_id <= 0){
  echo json_encode(["status"=>"error","message"=>"Missing user_id"]);
  exit;
}
if($full_name === ""){
  echo json_encode(["status"=>"error","message"=>"Full name required"]);
  exit;
}

/*
  NULLIF(?, '') => empty string ကို NULL ပြောင်းပေးမယ်
  (age/weight/height columns int ဖြစ်ပေမဲ့ MySQL က auto convert လုပ်ပေးနိုင်)
*/
$sql = "UPDATE users SET
          full_name = ?,
          phone = NULLIF(?, ''),
          gender = NULLIF(?, ''),
          age = NULLIF(?, ''),
          weight_kg = NULLIF(?, ''),
          height_cm = NULLIF(?, '')
        WHERE id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssssi", $full_name, $phone, $gender, $age, $weight_kg, $height_cm, $user_id);

if(!$stmt->execute()){
  echo json_encode(["status"=>"error","message"=>"Update failed"]);
  exit;
}

echo json_encode(["status"=>"success"]);
