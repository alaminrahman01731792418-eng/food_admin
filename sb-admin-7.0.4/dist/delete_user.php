<?php
include('database_server/connection.php');

// Get user ID from URL
$id = $_GET['id'];

// Delete user from database
$sql = "DELETE FROM useraccount WHERE id = $id";

if($conn->query($sql)) {
    header("Location: edit.php");
} else {
    header("Location: user_table.php?message=Error deleting user&success=false");
}
exit();
?>