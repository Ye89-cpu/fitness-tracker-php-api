<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

// REQUIRED
$full_name = trim($_POST["full_name"] ?? "");
$username  = trim($_POST["username"] ?? "");
$email     = trim($_POST["email"] ?? "");
$password  = $_POST["password"] ?? "";
$phone     = trim($_POST["phone"] ?? "");

// OPTIONAL
$gender         = trim($_POST["gender"] ?? "");
$age            = trim($_POST["age"] ?? "");
$weight_kg      = trim($_POST["weight_kg"] ?? "");
$height_cm      = trim($_POST["height_cm"] ?? "");
$goal           = trim($_POST["goal"] ?? "");
$activity_level = trim($_POST["activity_level"] ?? "");

// validation
if ($full_name === "" || $username === "" || $email === "" || $password === "" || $phone === "") {
  echo json_encode(["success" => false, "message" => "Please fill all fields"]);
  exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  echo json_encode(["success" => false, "message" => "Invalid email"]);
  exit;
}
if (strlen($password) < 6) {
  echo json_encode(["success" => false, "message" => "Password must be at least 6 characters"]);
  exit;
}
if ($gender === "") $gender = "male";

// numeric optionals
$age = ($age === "" ? null : (int)$age);
$weight_kg = ($weight_kg === "" ? null : (int)$weight_kg);
$height_cm = ($height_cm === "" ? null : (int)$height_cm);

// ✅ handle file upload (profile_image)
$profile_image_path = null;

if (!empty($_FILES["profile_image"]) && $_FILES["profile_image"]["error"] === UPLOAD_ERR_OK) {
  $tmp = $_FILES["profile_image"]["tmp_name"];
  $orig = $_FILES["profile_image"]["name"];

  // allow only images
  $finfo = finfo_open(FILEINFO_MIME_TYPE);
  $mime = finfo_file($finfo, $tmp);
  finfo_close($finfo);

  $allowed = ["image/jpeg", "image/png", "image/webp"];
  if (!in_array($mime, $allowed, true)) {
    echo json_encode(["success" => false, "message" => "Only jpg/png/webp allowed"]);
    exit;
  }

  // destination folder
  $uploadDir = __DIR__ . "/uploads/profile/";
  if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
  }

  $ext = pathinfo($orig, PATHINFO_EXTENSION);
  $safeExt = strtolower($ext);
  if ($safeExt === "") $safeExt = "jpg";

  $newName = "u_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $safeExt;
  $dest = $uploadDir . $newName;

  if (!move_uploaded_file($tmp, $dest)) {
    echo json_encode(["success" => false, "message" => "Upload failed"]);
    exit;
  }

  // store relative path to DB
  $profile_image_path = "uploads/profile/" . $newName;
}

try {
  // duplicates
  $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
  $chk->execute([$email, $username]);
  if ($chk->fetch()) {
    echo json_encode(["success" => false, "message" => "Email or username already exists"]);
    exit;
  }

  $password_hash = password_hash($password, PASSWORD_DEFAULT);

  $stmt = $pdo->prepare("
    INSERT INTO users
    (full_name, username, email, password_hash, phone, gender, age, weight_kg, height_cm, goal, activity_level, profile_image, created_at)
    VALUES
    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
  ");

  $stmt->execute([
    $full_name,
    $username,
    $email,
    $password_hash,
    $phone,
    $gender,
    $age,
    $weight_kg,
    $height_cm,
    $goal,
    $activity_level,
    $profile_image_path
  ]);

  echo json_encode([
    "success" => true,
    "message" => "Registered successfully",
    "user_id" => (int)$pdo->lastInsertId(),
    "profile_image" => $profile_image_path
  ]);
} catch (PDOException $e) {
  echo json_encode(["success" => false, "message" => "Server error"]);
}
