<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

$servername = "localhost";
$dbUser     = "root";
$dbPass     = "";
$database   = "food_delivery";

// Database connection
$conn = new mysqli($servername, $dbUser, $dbPass, $database);
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

// Get POST data
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$pass  = isset($_POST['password']) ? $_POST['password'] : '';

// Check empty fields
if ($email === '' || $pass === '') {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    $conn->close();
    exit;
}

// Check if email exists - NOW INCLUDING STATUS
$sql = "SELECT id, username, email, phone, name, images, password, stutas FROM useraccount WHERE email = ? LIMIT 1";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(["status" => "error", "message" => "Preparation failed: " . $conn->error]);
    $conn->close();
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Email does not exist
    echo json_encode(["status" => "error", "message" => "Email does not exist"]);
    $stmt->close();
    $conn->close();
    exit;
}

// Fetch user
$user = $result->fetch_assoc();
$hashedPassword = $user['password'];
$userStatus = $user['stutas'];

// Check if account is deactivated
if ($userStatus === 'Deactive') {
    echo json_encode(["status" => "error", "message" => "Your account has been deactivated. Please contact support."]);
    $stmt->close();
    $conn->close();
    exit;
}

// Verify password
if (!password_verify($pass, $hashedPassword)) {
    echo json_encode(["status" => "error", "message" => "Incorrect password"]);
    $stmt->close();
    $conn->close();
    exit;
}

// Password matched, return user data (without password)
$responseUser = $user;
unset($responseUser['password']); // remove password

echo json_encode([
    "status"  => "success",
    "message" => "Login successful",
    "data"    => $responseUser
]);

$stmt->close();
$conn->close();
?>