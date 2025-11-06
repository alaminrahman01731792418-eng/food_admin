<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

// Database configuration
$host = "localhost";
$dbname = "food_delivery";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

$userId = $input['id'] ?? '';
$userPassword = $input['password'] ?? '';

// SELECT query with hashed password verification
try {
    $stmt = $pdo->prepare("SELECT id, password FROM useraccount WHERE id = :id");
    $stmt->bindParam(':id', $userId);
    $stmt->execute();

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Verify hashed password
        if (password_verify($userPassword, $user['password'])) {
            echo json_encode([
                "status" => "success",
                "message" => "Login successful",
                "user_id" => $user['id']
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid ID or password"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "User not found"]);
    }
} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database error"]);
}
?>