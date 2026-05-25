<?php
include 'db.php';
include 'auth.php';
requireAdmin();

$id = intval($_POST['id']);
$column = $_POST['column'];
$type = $_POST['type'];
$value = $_POST['value'];

if($type=='product'){
    $allowed = ['name','type','unit_price','qty'];
    if(in_array($column,$allowed)){
        $stmt = $conn->prepare("UPDATE products SET $column=? WHERE id=?");
        $stmt->bind_param('si',$value,$id);
        $stmt->execute();
    }
}

if($type=='sale'){
    $allowed = ['qty','unit_price'];
    if(in_array($column,$allowed)){
        $sale = $conn->query("SELECT * FROM sales WHERE id=$id")->fetch_assoc();
        $old_qty = $sale['qty'];
        $old_unit = $sale['unit_price'];
        $product_id = $sale['product_id'];

        // Update product stock
        if($column=='qty'){
            $diff = $value - $old_qty;
            $conn->query("UPDATE products SET qty=qty-$diff WHERE id=$product_id");
        }

        // Calculate total
        $new_qty = ($column=='qty') ? $value : $old_qty;
        $new_unit = ($column=='unit_price') ? $value : $old_unit;
        $new_total = $new_qty * $new_unit;

        $stmt = $conn->prepare("UPDATE sales SET $column=?, total=? WHERE id=?");
        $stmt->bind_param('ddi',$value,$new_total,$id);
        $stmt->execute();
    }
}
