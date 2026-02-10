<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

$user_id = isset($_GET["user_id"]) ? (int)$_GET["user_id"] : 0;
$featured_only = isset($_GET["featured_only"]) ? (int)$_GET["featured_only"] : 0;

try {
  $sql = "
    SELECT
      id, name, is_featured, sort_order, default_met, field_keys_json,
      created_by_user_id,
      CASE WHEN created_by_user_id IS NULL THEN 1 ELSE 0 END AS is_system
    FROM activity_types
    WHERE
      (created_by_user_id IS NULL OR created_by_user_id = ?)
      AND (? = 0 OR is_featured = 1)
    ORDER BY is_featured DESC, sort_order ASC, name ASC
  ";

  $stmt = $pdo->prepare($sql);
  $stmt->execute([$user_id, $featured_only]);

  echo json_encode(["success" => true, "types" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (PDOException $e) {
  echo json_encode(["success" => false, "message" => "Server error"]);
}
