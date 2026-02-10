<?php
header('Content-Type: application/json; charset=utf-8');

$DB_HOST = "127.0.0.1";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "fitness_tracker_mobile";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB connection failed"]);
    exit;
}
$conn->set_charset("utf8mb4");

$user_id = intval($_POST["user_id"] ?? 0);
if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Missing user_id"]);
    exit;
}

/*
  profile_image should store something like:
  uploads/profile/u_13_12345.jpg
*/
$sql = "SELECT 
            full_name,
            email,
            weight_kg,
            age,
            height_cm,
            profile_image
        FROM users
        WHERE id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

$row = $res->fetch_assoc();

echo json_encode([
    "status" => "success",
    "profile" => $row
], JSON_UNESCAPED_SLASHES);

$stmt->close();
$conn->close();
