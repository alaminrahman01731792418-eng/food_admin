<?php
include('database_server/connection.php');

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $birthday = $_POST['birthday'];
    $phone = $_POST['phone'];
    $status = $_POST['status'];
    
    $updateSql = "UPDATE useraccount SET 
                  name = '$name', 
                  username = '$username', 
                  email = '$email', 
                  birthday = '$birthday', 
                  phone = '$phone', 
                  stutas = '$status' 
                  WHERE id = $id";
    
    if($conn->query($updateSql)) {
        header("Location:edit.php");
    } else {
        header("Location: user_table.php?message=Error updating user&success=false");
    }
    exit();
}
?>