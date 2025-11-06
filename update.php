<?php
header('Content-Type: application/json');

$conn = new mysqli('localhost','root','','food_delivery');
if ($conn->connect_error) {
    die(json_encode(['success'=>false,'message'=>'DB connection failed']));
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'];
$name = $data['name'];
$phone = $data['phone'];

// Update query
$sql = "UPDATE `useraccount` SET `name`='$name', `phone`='$phone' WHERE `id`='$id'";
if ($conn->query($sql)) {
    echo json_encode(['success'=>true,'message'=>'User information updated successfully']);
} else {
    echo json_encode(['success'=>false,'message'=>$conn->error]);
}

$conn->close();
?>
