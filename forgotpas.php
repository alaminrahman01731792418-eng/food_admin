<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = "localhost";
$username = "root";
$password = "";
$dbname = "food_delivery";

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

// GET the JSON data from Flutter
$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON data"]);
    exit;
}

$email = $data['email'] ?? '';

if (empty($email)) {
    echo json_encode(["status" => "error", "message" => "Email is required"]);
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => "error", "message" => "Invalid email format"]);
    exit;
}

try {
    // Step 1: Check if email exists in useraccount table
    $check_sql = "SELECT id, email FROM `useraccount` WHERE `email` = ?";
    $check_stmt = $conn->prepare($check_sql);
    
    if (!$check_stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows == 0) {
        echo json_encode([
            "status" => "error", 
            "message" => "Email not found in user account"
        ]);
        $check_stmt->close();
        $conn->close();
        exit;
    }
    
    // Step 2: Insert into forget_password table
    $insert_sql = "INSERT INTO `forget_password` (`email`, `time`) VALUES (?, NOW())";
    $insert_stmt = $conn->prepare($insert_sql);
    
    if (!$insert_stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $insert_stmt->bind_param("s", $email);
    
    if ($insert_stmt->execute()) {
        echo json_encode([
            "status" => "success", 
            "message" => "Your password reset is pending. You will receive a notification in your email. Please reply if this is you.
."
        ]);
    } else {
        echo json_encode([
            "status" => "error", 
            "message" => "Failed to process your request. Please try again."
        ]);
    }
    
    $insert_stmt->close();
    $check_stmt->close();
    
} catch (Exception $e) {
    error_log("Forget Password Error: " . $e->getMessage());
    echo json_encode([
        "status" => "error", 
        "message" => "Server error occurred. Please try again later."
    ]);
}

$conn->close();
?>