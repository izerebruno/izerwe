<?php
include 'db.php';
include 'auth.php';
requireLogin();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = trim($_POST['name']);
    $type = trim($_POST['type']);
    $unit_price = floatval($_POST['unit_price']);
    $qty = intval($_POST['qty']);
    $user_id = $_SESSION['user_id'];

    // Insert into purchases table
    $stmt = $conn->prepare("INSERT INTO purchases (product_name,type,unit_price,qty,added_by) VALUES (?,?,?,?,?)");
    $stmt->bind_param("ssidi",$name,$type,$unit_price,$qty,$user_id);
    $stmt->execute();

    // Sync products table
    $stmt2 = $conn->prepare("SELECT id, qty, unit_price FROM products WHERE name=? AND type=?");
    $stmt2->bind_param("ss",$name,$type);
    $stmt2->execute();
    $res = $stmt2->get_result();

    if($res->num_rows > 0){
        $product = $res->fetch_assoc();
        $old_qty = $product['qty'];
        $old_price = $product['unit_price'];
        $new_qty = $old_qty + $qty;
        $new_price = (($old_qty*$old_price)+($qty*$unit_price))/$new_qty;
        $stmt3 = $conn->prepare("UPDATE products SET qty=?, unit_price=? WHERE id=?");
        $stmt3->bind_param("idi",$new_qty,$new_price,$product['id']);
        $stmt3->execute();
    } else {
        $stmt3 = $conn->prepare("INSERT INTO products (name,type,unit_price,qty,created_by) VALUES (?,?,?,?,?)");
        $stmt3->bind_param("ssidi",$name,$type,$unit_price,$qty,$user_id);
        $stmt3->execute();
    }

    header("Location: user_dashboard.php");
    exit;
}
?>
