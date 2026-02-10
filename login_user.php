<?php
header("Content-Type: application/json; charset=UTF-8");
require "config.php";

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

if ($username === "" || $password === "") {
    echo json_encode(["success" => false, "message" => "Enter username and password"]);
    exit;
}

try {
    // Your table uses password_hash
    $stmt = $pdo->prepare("
        SELECT id, full_name, username, email, password_hash
        FROM users
        WHERE username = ?
        LIMIT 1
    ");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user["password_hash"])) {
        echo json_encode(["success" => false, "message" => "Invalid username or password"]);
        exit;
    }

    // Return the exact structure your Kotlin reads: obj.user.id, full_name, username, email
    echo json_encode([
        "success" => true,
        "message" => "Login success",
        "user" => [
            "id" => (int)$user["id"],
            "full_name" => $user["full_name"],
            "username" => $user["username"],
            "email" => $user["email"]
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Server error"]);
}
