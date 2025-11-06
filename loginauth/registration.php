<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// Turn off error reporting to avoid HTML in response but log errors
error_reporting(0);
ini_set('display_errors', 0);

$servername = "localhost";
$username   = "root";
$password   = "";
$database   = "food_delivery";

// ✅ Database connection
$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed: " . $conn->connect_error]);
    exit;
}

// ✅ Set charset to UTF-8
$conn->set_charset("utf8mb4");

// ✅ Log received data for debugging
file_put_contents('debug.log', "Received POST data: " . print_r($_POST, true) . "\n", FILE_APPEND);
file_put_contents('debug.log', "Received FILES data: " . print_r($_FILES, true) . "\n", FILE_APPEND);

// ✅ Receive and sanitize input
$fullname  = isset($_POST['name']) ? trim($_POST['name']) : '';
$username  = isset($_POST['username']) ? trim($_POST['username']) : '';
$phone     = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$email     = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
$password  = isset($_POST['password']) ? $_POST['password'] : '';

// ✅ Check if any field is empty
if (empty($fullname) || empty($username) || empty($phone) || empty($email) || empty($password)) {
    $response = ["success" => false, "message" => "All fields are required"];
    echo json_encode($response);
    $conn->close();
    exit;
}

// ✅ Full name validation
if (strlen($fullname) < 2 || strlen($fullname) > 100) {
    $response = ["success" => false, "message" => "Full name must be between 2-100 characters"];
    echo json_encode($response);
    $conn->close();
    exit;
}

// ✅ Username validation
if (strlen($username) < 3 || strlen($username) > 50) {
    $response = ["success" => false, "message" => "Username must be between 3-50 characters"];
    echo json_encode($response);
    $conn->close();
    exit;
}

if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $response = ["success" => false, "message" => "Username can only contain letters, numbers, and underscores"];
    echo json_encode($response);
    $conn->close();
    exit;
}

// ✅ Phone validation
if (!preg_match('/^[0-9+]{11,15}$/', $phone)) {
    $response = ["success" => false, "message" => "Please provide a valid phone number (11-15 digits)"];
    echo json_encode($response);
    $conn->close();
    exit;
}

// ✅ Email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response = ["success" => false, "message" => "Please provide a valid email"];
    echo json_encode($response);
    $conn->close();
    exit;
}

// ✅ Password validation
if (strlen($password) < 6) {
    $response = ["success" => false, "message" => "Password must be at least 6 characters"];
    echo json_encode($response);
    $conn->close();
    exit;
}

// ✅ Handle image upload
$imagePath = null;
if (isset($_FILES['images']) && $_FILES['images']['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['images']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/';
        
        // Create uploads directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0777, true)) {
                $response = ["success" => false, "message" => "Failed to create upload directory"];
                echo json_encode($response);
                $conn->close();
                exit;
            }
        }
        
        $fileExtension = strtolower(pathinfo($_FILES['images']['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        // Check file extension
        if (!in_array($fileExtension, $allowedExtensions)) {
            $response = ["success" => false, "message" => "Only JPG, JPEG, PNG & GIF files are allowed"];
            echo json_encode($response);
            $conn->close();
            exit;
        }
        
        // Check file size (max 2MB)
        if ($_FILES['images']['size'] > 2 * 1024 * 1024) {
            $response = ["success" => false, "message" => "File size must be less than 2MB"];
            echo json_encode($response);
            $conn->close();
            exit;
        }
        
        // Generate unique filename
        $filename = uniqid() . '_' . time() . '.' . $fileExtension;
        $imagePath = $uploadDir . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($_FILES['images']['tmp_name'], $imagePath)) {
            $response = ["success" => false, "message" => "Failed to upload image"];
            echo json_encode($response);
            $conn->close();
            exit;
        }
    } else {
        // File upload error
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'File too large',
            UPLOAD_ERR_FORM_SIZE => 'File too large',
            UPLOAD_ERR_PARTIAL => 'File upload incomplete',
            UPLOAD_ERR_NO_FILE => 'No file uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
        ];
        $errorMsg = $uploadErrors[$_FILES['images']['error']] ?? 'Unknown upload error';
        $response = ["success" => false, "message" => "Image upload failed: $errorMsg"];
        echo json_encode($response);
        $conn->close();
        exit;
    }
}

// ✅ Check existing email, username, or phone
$checkSql = "SELECT id, name, email, phone FROM useraccount WHERE email = ? OR name = ? OR phone = ?";
$stmt = $conn->prepare($checkSql);
if (!$stmt) {
    $response = ["success" => false, "message" => "Database preparation failed"];
    echo json_encode($response);
    $conn->close();
    exit;
}

$stmt->bind_param("sss", $email, $username, $phone);
if (!$stmt->execute()) {
    $response = ["success" => false, "message" => "Database query failed"];
    echo json_encode($response);
    $stmt->close();
    $conn->close();
    exit;
}

$result = $stmt->get_result();
$existingUsers = [];
while ($row = $result->fetch_assoc()) {
    $existingUsers[] = $row;
}
$stmt->close();

// Check for duplicates
foreach ($existingUsers as $user) {
    if (strtolower($user['email']) === strtolower($email)) {
        $response = ["success" => false, "message" => "This email is already registered"];
        echo json_encode($response);
        $conn->close();
        exit;
    }
    if ($user['name'] === $username) {
        $response = ["success" => false, "message" => "This username is already taken"];
        echo json_encode($response);
        $conn->close();
        exit;
    }
    if ($user['phone'] === $phone) {
        $response = ["success" => false, "message" => "This phone number is already registered"];
        echo json_encode($response);
        $conn->close();
        exit;
    }
}

// ✅ Hash password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);
if ($hashedPassword === false) {
    $response = ["success" => false, "message" => "Password hashing failed"];
    echo json_encode($response);
    $conn->close();
    exit;
}

// ✅ Insert new user with all fields
if ($imagePath) {
    $insertSql = "INSERT INTO useraccount (name, username, phone, email, password, images) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insertSql);
    if (!$stmt) {
        $response = ["success" => false, "message" => "Database preparation failed for insert"];
        echo json_encode($response);
        $conn->close();
        exit;
    }
    $stmt->bind_param("ssssss", $fullname, $username, $phone, $email, $hashedPassword, $imagePath);
} else {
    $insertSql = "INSERT INTO useraccount (name, username, phone, email, password) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insertSql);
    if (!$stmt) {
        $response = ["success" => false, "message" => "Database preparation failed for insert"];
        echo json_encode($response);
        $conn->close();
        exit;
    }
    $stmt->bind_param("sssss", $fullname, $username, $phone, $email, $hashedPassword);
}

// ✅ Execute insertion
if ($stmt->execute()) {
    $userId = $stmt->insert_id;
    
    // Get user data for response (without password)
    $userSql = "SELECT id, name, username, email, phone, images, created_at FROM useraccount WHERE id = ?";
    $userStmt = $conn->prepare($userSql);
    if ($userStmt) {
        $userStmt->bind_param("i", $userId);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $userData = $userResult->fetch_assoc();
        $userStmt->close();
    } else {
        $userData = null;
    }
    
    $response = [
        "success" => true,
        "message" => "Registration successful",
        "user_id" => $userId,
        "user" => $userData
    ];
    echo json_encode($response);
} else {
    $errorMsg = $stmt->error;
    
    // Delete uploaded image if insertion failed
    if ($imagePath && file_exists($imagePath)) {
        unlink($imagePath);
    }
    
    if (stripos($errorMsg, 'duplicate') !== false) {
        $response = ["success" => false, "message" => "Email, username or phone number is already registered"];
    } else {
        $response = ["success" => false, "message" => "Registration failed: " . $errorMsg];
    }
    echo json_encode($response);
}

// ✅ Close
if (isset($stmt)) {
    $stmt->close();
}
$conn->close();

// Ensure no extra output
exit;
?>