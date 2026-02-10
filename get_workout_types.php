<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

try {
    $stmt = $pdo->query("
        SELECT id, name
        FROM workout_types
        ORDER BY name ASC
    ");

    // Return ARRAY, not object
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    // Return empty array to avoid ParseError
    echo json_encode([]);
}
