<?php
include 'db.php';
include 'auth.php';
requireAdmin();

$search_type = $_GET['search_type'] ?? '';
$search_product_name = trim($_GET['search_product_name'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

// Product stock value
$product_total = $conn->query("SELECT SUM(unit_price * qty) AS total_value FROM products")->fetch_assoc()['total_value'] ?? 0;

// Sales total value
$sales_total = $conn->query("SELECT SUM(total) AS total_value FROM sales")->fetch_assoc()['total_value'] ?? 0;

echo "<h2>Stock Summary</h2>";
echo "<p><strong>purchase Stock Value:</strong> $product_total</p>";
echo "<p><strong>Total Sales Value:</strong> $sales_total</p>";
echo "<hr>";

// Products Table
if($search_type=='' || $search_type=='product'){
    $sql = "SELECT * FROM products WHERE 1";
    if($search_product_name) $sql .= " AND name LIKE '%$search_product_name%'";
    $res = $conn->query($sql);
    echo "<h2>PURCHASE</h2><table class='table'>
          <tr><th>ID</th><th>Name</th><th>Type</th><th>Unit Price</th><th>Qty</th><th>Total Price</th><th>Created By</th><th>Action</th></tr>";
    while($row=$res->fetch_assoc()){
        $total_price = $row['unit_price'] * $row['qty'];
        echo "<tr>
            <td>{$row['id']}</td>
            <td contenteditable='true' class='editable' data-id='{$row['id']}' data-column='name' data-type='product'>".htmlspecialchars($row['name'])."</td>
            <td contenteditable='true' class='editable' data-id='{$row['id']}' data-column='type' data-type='product'>".htmlspecialchars($row['type'])."</td>
            <td contenteditable='true' class='editable' data-id='{$row['id']}' data-column='unit_price' data-type='product'>{$row['unit_price']}</td>
            <td contenteditable='true' class='editable' data-id='{$row['id']}' data-column='qty' data-type='product'>{$row['qty']}</td>
            <td>$total_price</td>
            
            <td><a href='delete.php?type=product&id={$row['id']}' onclick='return confirm(\"Delete this product?\")'>Delete</a></td>
        </tr>";
    }
    echo "</table><hr>";
}

// Sales Table
if($search_type=='' || $search_type=='sale'){
    $sql = "SELECT s.id, p.name AS product_name, p.type AS product_type, u.username AS sold_by, s.qty, s.unit_price, s.total, s.sold_at, s.product_id
            FROM sales s
            JOIN products p ON s.product_id=p.id
            JOIN users u ON s.sold_by=u.id
            WHERE 1";
    if($search_product_name) $sql .= " AND p.name LIKE '%$search_product_name%'";
    if($start_date) $sql .= " AND s.sold_at >= '$start_date'";
    if($end_date) $sql .= " AND s.sold_at <= '$end_date'";
    $sql .= " ORDER BY s.sold_at DESC";

    $res = $conn->query($sql);
    echo "<h2>Sales</h2><table class='table'>
          <tr><th>ID</th><th>Product</th><th>Type</th><th>Sold By</th><th>Qty</th><th>Unit Price</th><th>Total</th><th>Sold At</th><th>Action</th></tr>";
    while($row=$res->fetch_assoc()){
        echo "<tr>
            <td>{$row['id']}</td>
            <td>".htmlspecialchars($row['product_name'])."</td>
            <td>".htmlspecialchars($row['product_type'])."</td>
            <td>".htmlspecialchars($row['sold_by'])."</td>
            <td contenteditable='true' class='editable' data-id='{$row['id']}' data-column='qty' data-type='sale'>{$row['qty']}</td>
            <td contenteditable='true' class='editable' data-id='{$row['id']}' data-column='unit_price' data-type='sale'>{$row['unit_price']}</td>
            <td>{$row['total']}</td>
            <td>{$row['sold_at']}</td>
            <td><a href='delete.php?type=sale&id={$row['id']}' onclick='return confirm(\"Delete this sale?\")'>Delete</a></td>
        </tr>";
    }
    echo "</table>";
}
