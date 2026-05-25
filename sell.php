<?php
include 'db.php';
include 'auth.php';
requireLogin();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $id = intval($_POST['id']);
    $sell_qty = intval($_POST['qty']);
    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $res = $stmt->get_result();

    if($res->num_rows > 0){
        $product = $res->fetch_assoc();
        if($sell_qty > 0 && $sell_qty <= $product['qty']){
            $new_qty = $product['qty'] - $sell_qty;
            $conn->query("UPDATE products SET qty=$new_qty WHERE id=$id");
            $total = $sell_qty * $product['unit_price'];
            $insert = $conn->prepare("INSERT INTO sales (product_id,sold_by,qty,unit_price,total) VALUES (?,?,?,?,?)");
            $insert->bind_param("iiidd",$id,$user_id,$sell_qty,$product['unit_price'],$total);
            $insert->execute();
        }
    }
}
header('Location: index.php');
exit;
?>
