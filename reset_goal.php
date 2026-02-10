<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

$user_id = (int)($_POST["user_id"] ?? 0);
if ($user_id <= 0) { echo json_encode(["status"=>"error"]); exit; }

try {
  $stmt = $pdo->prepare("DELETE FROM goals WHERE user_id=?");
  $stmt->execute([$user_id]);
  echo json_encode(["status"=>"success"]);
} catch (PDOException $e) {
  echo json_encode(["status"=>"error","message"=>"Server error"]);
}
