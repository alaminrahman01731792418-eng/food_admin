<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "food_delivery"; 

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => $conn->connect_error]));
}

$name = $_POST['name'] ?? '';
$amount = $_POST['amount'] ?? '';
$quantity = $_POST['quantity'] ?? '';
$itemname = $_POST['itemname'] ?? '';
$location = $_POST['location'] ?? '';
$userid = $_POST['userid'] ?? '';

$stmt = $conn->prepare("INSERT INTO `payment` 
(`paymentAmount`, `customerName`, `itemName`, `itemCount`, `location`, `userid`) 
VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssiss", $amount, $name, $itemname, $quantity, $location, $userid);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "fail", "error" => $stmt->error]);
}

$stmt->close();
$conn->close();
?>
