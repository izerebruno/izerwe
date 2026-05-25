<?php
include 'db.php';
include 'auth.php';
requireLogin();

$id = intval($_POST['id']);
$field = $_POST['field'];
$value = $_POST['value'];
$type = $_POST['type'] ?? 'price'; // 'price' or 'qty'

$allowed = ['product_name','type','unit_price','qty'];
if(!in_array($field,$allowed)) die('Invalid field');

// Update purchases table
$stmt = $conn->prepare("UPDATE purchases SET $field=? WHERE id=?");
if($field=='unit_price' || $field=='qty') $stmt->bind_param("di",$value,$id);
else $stmt->bind_param("si",$value,$id);
$stmt->execute();

// Only sync qty changes with products table
if($type==='qty'){
    $purchase = $conn->query("SELECT * FROM purchases WHERE id=$id")->fetch_assoc();
    $product = $conn->query("SELECT * FROM products WHERE name='{$purchase['product_name']}' AND type='{$purchase['type']}'")->fetch_assoc();
    if($product){
        $stmt2 = $conn->prepare("UPDATE products SET qty=? WHERE id=?");
        $stmt2->bind_param("ii",$purchase['qty'],$product['id']);
        $stmt2->execute();
    }
}

echo 'Updated';
?>
