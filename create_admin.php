<?php
include 'db.php';

$username = "admin";
$password = password_hash("admin123", PASSWORD_DEFAULT); // change later
$role = "admin";

// Check if admin already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE role='admin' LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows > 0){
    echo "Admin already exists.";
} else {
    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $password, $role);
    if($stmt->execute()){
        echo "Admin account created. Username: admin, Password: admin123";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
