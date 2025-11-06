<?php
header('Content-Type: application/json');

// Database connection
$host = "localhost";
$user = "root"; // XAMPP default
$pass = "";     // XAMPP default
$dbname = "food_delivery";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Fetch categories
$categories = [];
$cat_result = $conn->query("SELECT * FROM categories");
while($row = $cat_result->fetch_assoc()) {
    $categories[] = $row['name']; // শুধু name পাঠাচ্ছি
}

// Fetch items
$items = [];
$item_result = $conn->query("SELECT i.id, i.name, i.price, i.imageUrl, c.name AS category
                             FROM items i
                             JOIN categories c ON i.category_id = c.id");
while($row = $item_result->fetch_assoc()) {
    $items[] = [
        "id" => $row['id'],
        "name" => $row['name'],
        "price" => $row['price'],
        "category" => $row['category'],
        "imageUrl" => $row['imageUrl']
    ];
}

// Add "All" category on top
array_unshift($categories, "All");

// Prepare response
$response = [
    "categories" => $categories,
    "items" => $items
];

// Output JSON
echo json_encode($response, JSON_PRETTY_PRINT);

$conn->close();
?>
