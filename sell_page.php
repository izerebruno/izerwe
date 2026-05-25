<?php
include 'db.php';
include 'auth.php';
requireLogin();

/* =========================
   ADD SALE (FIFO SAFE VERSION)
========================= */
if($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add_sale'){

    $product_name = trim($_POST['product_name'] ?? '');
    $qty_to_sell = intval($_POST['qty'] ?? 0);
    $unit_price = floatval($_POST['unit_price'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if($product_name == '' || $qty_to_sell <= 0){
        die("Invalid input");
    }

    $product_name_safe = $conn->real_escape_string($product_name);

    /* =========================
       🔥 ADDED STOCK CHECK ONLY
    ========================= */
    $checkStock = $conn->query("
        SELECT SUM(qty) AS total_stock
        FROM products
        WHERE name='$product_name_safe'
    ");

    $stockData = $checkStock->fetch_assoc();
    $total_stock = $stockData['total_stock'] ?? 0;

    if($qty_to_sell > $total_stock){
        die("<script>
            alert('Not enough stock! Available quantity: $total_stock');
            window.history.back();
        </script>");
    }

    /* =========================
       ORIGINAL LOGIC (UNCHANGED)
    ========================= */

    $stocks = $conn->query("
        SELECT * FROM products
        WHERE name='$product_name_safe' AND qty > 0
        ORDER BY id ASC
    ");

    if(!$stocks || $stocks->num_rows == 0){
        die("Product not found or out of stock");
    }

    $remaining = $qty_to_sell;
    $product_id_used = 0;

    while($remaining > 0 && $row = $stocks->fetch_assoc()){

        $product_id_used = $row['id'];

        if($row['qty'] >= $remaining){
            $conn->query("UPDATE products SET qty = qty - $remaining WHERE id={$row['id']}");
            $remaining = 0;
        } else {
            $remaining -= $row['qty'];
            $conn->query("UPDATE products SET qty = 0 WHERE id={$row['id']}");
        }
    }

    if($remaining > 0){
        die("Not enough stock to complete sale");
    }

    $total = $qty_to_sell * $unit_price;

    $stmt = $conn->prepare("
        INSERT INTO sales (product_id, sold_by, qty, unit_price, total)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->bind_param("iiidd", $product_id_used, $user_id, $qty_to_sell, $unit_price, $total);
    $stmt->execute();
}

/* =========================
   DELETE SALE (RESTORE STOCK)
========================= */
if($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'delete_sale'){

    $id = intval($_POST['id'] ?? 0);

    $res = $conn->query("SELECT * FROM sales WHERE id=$id");

    if($res && $res->num_rows > 0){
        $sale = $res->fetch_assoc();

        // restore stock
        $conn->query("
            UPDATE products
            SET qty = qty + {$sale['qty']}
            WHERE id = {$sale['product_id']}
        ");

        // delete sale
        $conn->query("DELETE FROM sales WHERE id=$id");
    }

    exit;
}

/* =========================
   SEARCH FILTER
========================= */
$product_search = $_GET['product'] ?? '';
$date_from = $_GET['from'] ?? '';
$date_to = $_GET['to'] ?? '';

$sql = "
SELECT s.*, p.name
FROM sales s
JOIN products p ON s.product_id = p.id
WHERE s.sold_by = {$_SESSION['user_id']}
";

if($product_search != ''){
    $safe = $conn->real_escape_string($product_search);
    $sql .= " AND p.name LIKE '%$safe%'";
}

if($date_from != '' && $date_to != ''){
    $sql .= " AND DATE(s.sold_at) BETWEEN '$date_from' AND '$date_to'";
}

$sql .= " ORDER BY s.sold_at DESC";

$sales = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales System</title>

    <style>
        body{font-family:Arial;margin:0;background:#f4f6f9}
        .header{background:#111827;color:white;padding:15px;display:flex;justify-content:space-between}
        .container{padding:20px}
        .card{background:white;padding:20px;border-radius:10px;margin-bottom:15px}
        table{width:100%;border-collapse:collapse}
        th,td{border:1px solid #ddd;padding:10px;text-align:center}
        th{background:#374151;color:white}
        input,button{padding:10px;margin:5px}
        button{background:#2563eb;color:white;border:none;cursor:pointer}
        button:hover{background:#1d4ed8}
        .back{background:#10b981;color:white;padding:8px 12px;text-decoration:none;border-radius:5px}
        .logout{background:red;color:white;padding:8px 12px;text-decoration:none;border-radius:5px}
    </style>

    <script>
        function deleteSale(id){
            if(!confirm("Are you sure you want to delete this sale?")) return;

            const xhr = new XMLHttpRequest();
            xhr.open("POST", "sell_page.php", true);
            xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

            xhr.onreadystatechange = function(){
                if(xhr.readyState === 4 && xhr.status === 200){
                    location.reload();
                }
            };

            xhr.send("action=delete_sale&id=" + id);
        }
    </script>
</head>

<body>

<div class="header">
    <h2>WELCOME TO IZERWE SHOP</h2>
    <div>
        <a class="back" href="index.php">Purchase</a>
        <a class="logout" href="logout.php?redirect=index.php">Logout</a>
    </div>
</div>

<div class="container">

<!-- ADD SALE -->
<div class="card">
<h3>Add Sale</h3>

<form method="POST">
    <input type="hidden" name="action" value="add_sale">

    <input type="text" name="product_name" placeholder="Product Name" required>
    <input type="number" name="qty" placeholder="Quantity" required>
    <input type="number" step="0.01" name="unit_price" placeholder="Selling Price" required>

    <button type="submit">Sell</button>
</form>
</div>

<!-- SEARCH -->
<div class="card">
<h3>Search Sales</h3>

<form method="GET">
    <input type="text" name="product" placeholder="Product name"
           value="<?= htmlspecialchars($product_search) ?>">

    <input type="date" name="from" value="<?= $date_from ?>">
    <input type="date" name="to" value="<?= $date_to ?>">

    <button type="submit">Search</button>
    <a class="back" href="sell_page.php">Back</a>
</form>
</div>

<!-- TABLE -->
<div class="card">
<h3>Sales History</h3>

<table>
<tr>
    <th>Product</th>
    <th>Unit Price</th>
    <th>Qty</th>
    <th>Total</th>
    <th>Date</th>
    <th>Action</th>
</tr>

<?php
$total = 0;
while($s = $sales->fetch_assoc()):
$total += $s['total'];
?>

<tr>
    <td><?= htmlspecialchars($s['name']) ?></td>
    <td><?= number_format($s['unit_price'],2) ?></td>
    <td><?= $s['qty'] ?></td>
    <td><?= number_format($s['total'],2) ?></td>
    <td><?= $s['sold_at'] ?></td>

    <td>
        <button onclick="deleteSale(<?= $s['id'] ?>)" style="background:red;">
            Delete
        </button>
    </td>
</tr>

<?php endwhile; ?>

</table>

<br>
<b>Total Sales: <?= number_format($total,2) ?> RWF</b>

</div>

</div>

</body>
</html>