<?php
include 'db.php';
include 'auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);
    $type = trim($_POST['type']);
    $unit_price = floatval($_POST['unit_price']);
    $qty = intval($_POST['qty']);
    $user_id = $_SESSION['user_id'];

    /*
        IMPORTANT RULE:
        We ONLY merge if name + type + unit_price are EXACTLY same
        Otherwise we create a new record
    */

    $stmt = $conn->prepare("
        SELECT * FROM products 
        WHERE name=? AND type=? AND unit_price=?
    ");
    $stmt->bind_param("ssd", $name, $type, $unit_price);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {

        // SAME product + SAME price → update quantity only
        $row = $res->fetch_assoc();

        $new_qty = $row['qty'] + $qty;

        $update = $conn->prepare("
            UPDATE products 
            SET qty=? 
            WHERE id=?
        ");
        $update->bind_param("ii", $new_qty, $row['id']);
        $update->execute();

    } else {

        // DIFFERENT price OR new product → INSERT NEW ROW
        $insert = $conn->prepare("
            INSERT INTO products (name, type, unit_price, qty, created_by)
            VALUES (?, ?, ?, ?, ?)
        ");
        $insert->bind_param("ssdii", $name, $type, $unit_price, $qty, $user_id);
        $insert->execute();
    }
}

header('Location: index.php');
exit;
?>