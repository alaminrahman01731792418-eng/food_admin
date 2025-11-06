<?php 

// Database connection
$host = "localhost";
$user = "root"; // XAMPP default
$pass = "";     // XAMPP default
$dbname = "food_delivery";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}




?>