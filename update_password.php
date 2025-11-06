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
$oldPassword = $input['old_password'] ?? '';
$newPassword = $input['new_password'] ?? '';

// Validate input
if (empty($userId) || empty($oldPassword) || empty($newPassword)) {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit();
}

// Check if new password is at least 6 characters
if (strlen($newPassword) < 6) {
    echo json_encode(["status" => "error", "message" => "New password must be at least 6 characters"]);
    exit();
}

try {
    // First check if old password is correct
    $stmt = $pdo->prepare("SELECT id, password FROM useraccount WHERE id = :id");
    $stmt->bindParam(':id', $userId);
    $stmt->execute();

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Verify old password
        if (password_verify($oldPassword, $user['password'])) {
            // Old password is correct, now update with new hashed password
            $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            $updateStmt = $pdo->prepare("UPDATE useraccount SET password = :new_password WHERE id = :id");
            $updateStmt->bindParam(':new_password', $newHashedPassword);
            $updateStmt->bindParam(':id', $userId);
            
            if ($updateStmt->execute()) {
                echo json_encode([
                    "status" => "success",
                    "message" => "Password updated successfully"
                ]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to update password"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Old password is incorrect"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "User not found"]);
    }
} catch(PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>