<?php
include 'db.php';
include 'auth.php';
requireAdmin();

if (!isset($_GET['id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$purchase_id = intval($_GET['id']);

/*
========================================
1. GET PRODUCT DETAILS
========================================
*/

$stmt = $conn->prepare("
    SELECT id, qty
    FROM products
    WHERE id = ?
");

$stmt->bind_param("i", $purchase_id);
$stmt->execute();

$result = $stmt->get_result();
$product = $result->fetch_assoc();

/* Product not found */
if (!$product) {
    echo "<script>
        alert('Purchase not found.');
        window.location.href='admin_dashboard.php';
    </script>";
    exit();
}

$product_id = $product['id'];
$purchased_qty = $product['qty'];

/*
========================================
2. CHECK TOTAL SOLD
========================================
*/

$checkSales = $conn->prepare("
    SELECT SUM(qty) AS total_sold
    FROM sales
    WHERE product_id = ?
");

$checkSales->bind_param("i", $product_id);
$checkSales->execute();

$salesResult = $checkSales->get_result();
$soldData = $salesResult->fetch_assoc();

$total_sold = $soldData['total_sold'] ?? 0;

/*
========================================
3. NEW ADDED LOGIC (YOUR REQUEST)
========================================
*/

if ($purchased_qty > 0 && $total_sold > 0) {

    echo "<script>
        alert('Cannot delete purchase because stock has already been used.');
        window.location.href='admin_dashboard.php';
    </script>";

    exit();
}

/*
ALLOW DELETE IF:
- purchased quantity = 0
OR
- total sold = 0
*/

/*
========================================
4. DELETE PRODUCT
========================================
*/

$delete = $conn->prepare("
    DELETE FROM products
    WHERE id = ?
");

$delete->bind_param("i", $purchase_id);
$delete->execute();

header("Location: admin_dashboard.php");
exit();
?>