<?php
include 'db.php';
include 'auth.php';
requireLogin();

// Ensure only admin accesses this page
if(!isAdmin()){
    die("Access denied.");
}

$adminId = $_SESSION['user_id'];
$message = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Update username
    if(!empty($username)){
        $stmt = $conn->prepare("UPDATE users SET username=? WHERE id=?");
        $stmt->bind_param("si", $username, $adminId);
        $stmt->execute();
    }

    // Update password
    if(!empty($password)){
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $hashed, $adminId);
        $stmt->execute();
    }

    $message = "Profile updated successfully!";
}

// Load current admin info
$stmt = $conn->prepare("SELECT username FROM users WHERE id=?");
$stmt->bind_param("i", $adminId);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Profile - IZERWE SHOP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<h1>Update Admin Profile</h1>

<?php if($message): ?>
    <p style="color:green;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<form method="POST">
    <label>Username</label><br>
    <input type="text" name="username" value="<?= htmlspecialchars($admin['username']) ?>" required><br><br>

    <label>New Password (leave blank if no change)</label><br>
    <input type="password" name="password"><br><br>

    <button type="submit">Update Profile</button>
</form>

<p><a href="admin_dashboard.php">Back to Dashboard</a></p>
</body>
</html>
