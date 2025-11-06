<?php
include('database_server/connection.php');

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "SELECT * FROM payment WHERE id = $id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $payment = $result->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode($payment);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Payment not found']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Payment ID is required']);
}
?>