<?php
include 'db.php';
include 'auth.php';
requireLogin();

$id = intval($_POST['id']);
$purchase = $conn->query("SELECT * FROM purchases WHERE id=$id")->fetch_assoc();

if($purchase){
    // Reduce qty in products table
    $product = $conn->query("SELECT * FROM products WHERE name='{$purchase['product_name']}' AND type='{$purchase['type']}'")->fetch_assoc();
    if($product){
        $new_qty = $product['qty'] - $purchase['qty'];
        if($new_qty < 0) $new_qty = 0;
        $conn->query("UPDATE products SET qty=$new_qty WHERE id={$product['id']}");
    }
    // Delete purchase
    $conn->query("DELETE FROM purchases WHERE id=$id");
}

echo 'Deleted';
?>
