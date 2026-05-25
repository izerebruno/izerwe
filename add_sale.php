<?php
include 'db.php';
include 'auth.php';
requireLogin();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $product_id = intval($_POST['product_id']);
    $qty_sold = intval($_POST['qty']);
    $unit_price = floatval($_POST['unit_price']);
    $user_id = $_SESSION['user_id'];

    if($product_id <= 0 || $qty_sold <= 0 || $unit_price <= 0){
        die('Invalid input');
    }

    // Get product info
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i",$product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if(!$product){
        die('Product not found');
    }

    if($qty_sold > $product['qty']){
        die('Quantity exceeds stock');
    }

    // Insert into sales
    $total = $qty_sold * $unit_price;
    $stmt2 = $conn->prepare("INSERT INTO sales (product_id, sold_by, qty, unit_price, total) VALUES (?,?,?,?,?)");
    $stmt2->bind_param("iiidd", $product_id, $user_id, $qty_sold, $unit_price, $total);
    $stmt2->execute();

    // Reduce stock in products table
    $new_qty = $product['qty'] - $qty_sold;
    $stmt3 = $conn->prepare("UPDATE products SET qty=? WHERE id=?");
    $stmt3->bind_param("ii", $new_qty, $product_id);
    $stmt3->execute();

    header('Location: user_dashboard.php');
    exit;
}
?>
