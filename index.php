<?php
include 'db.php';
include 'auth.php';
requireLogin();

$total_value = 0;

/* =========================
   SEARCH + DATE FILTER
========================= */
$product_search = $_GET['product'] ?? '';
$date_from = $_GET['from'] ?? '';
$date_to = $_GET['to'] ?? '';

$sql = "SELECT * FROM products WHERE 1=1";

if ($product_search != '') {
    $sql .= " AND name LIKE '%$product_search%'";
}

if ($date_from != '' && $date_to != '') {
    $sql .= " AND DATE(created_at) BETWEEN '$date_from' AND '$date_to'";
} elseif ($date_from != '') {
    $sql .= " AND DATE(created_at) >= '$date_from'";
} elseif ($date_to != '') {
    $sql .= " AND DATE(created_at) <= '$date_to'";
}

$sql .= " ORDER BY name";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>IZERWE SHOP Dashboard</title>

    <style>
        body{
            font-family: Arial;
            margin:0;
            background:#f4f6f9;
        }

        .header{
            background:#1f2937;
            color:white;
            padding:15px 20px;
            display:flex;
            justify-content:space-between;
            align-items:center;
        }

        .container{
            padding:20px;
        }

        .card{
            background:white;
            padding:20px;
            border-radius:10px;
            margin-bottom:20px;
            box-shadow:0 2px 8px rgba(0,0,0,0.1);
        }

        table{
            width:100%;
            border-collapse:collapse;
            background:white;
        }

        th, td{
            border:1px solid #ddd;
            padding:10px;
            text-align:center;
        }

        th{
            background:#374151;
            color:white;
        }

        input, button{
            padding:10px;
            margin:5px;
        }

        button{
            background:#2563eb;
            color:white;
            border:none;
            cursor:pointer;
        }

        button:hover{
            background:#1d4ed8;
        }

        .logout{
            background:red;
            color:white;
            padding:8px 12px;
            text-decoration:none;
            border-radius:5px;
        }

        .sell-link{
            margin-left:10px;
            color:white;
            background:#10b981;
            padding:8px 12px;
            border-radius:5px;
            text-decoration:none;
        }

        .back-btn{
            background:#10b981;
            color:white;
            padding:8px 12px;
            border-radius:5px;
            text-decoration:none;
        }
    </style>
</head>

<body>

<div class="header">
    <h2>WELCOME TO IZERWE SHOP</h2>

    <div>
        <a class="sell-link" href="sell_page.php">SELL PRODUCTS</a>
        <a class="logout" href="logout.php?redirect=index.php">Logout</a>
    </div>
</div>

<div class="container">

<!-- ADD PURCHASE -->
<div class="card">
<h3>Add Purchase</h3>

<form method="POST" action="add_purchase.php">
    <input type="text" name="name" placeholder="Product Name" required>
    <input type="text" name="type" placeholder="Category" required>
    <input type="number" step="0.01" name="unit_price" placeholder="Unit Price" required>
    <input type="number" name="qty" placeholder="Quantity" required>
    <button type="submit">Add / Update</button>
</form>
</div>

<!-- SEARCH BAR -->
<div class="card">
<h3>Search Products</h3>

<form method="GET">
    <input type="text" name="product" placeholder="Search product name"
           value="<?= $product_search ?>">

    <input type="date" name="from" value="<?= $date_from ?>">
    <input type="date" name="to" value="<?= $date_to ?>">

    <button type="submit">Search</button>

    <!-- BACK BUTTON -->
    <a class="back-btn" href="index.php">Back</a>
</form>
</div>

<!-- PRODUCTS -->
<div class="card">
<h3>Purchased Products</h3>

<table>
<tr>
    <th>Name</th>
    <th>Type</th>
    <th>Unit Price</th>
    <th>Quantity</th>
    <th>Total</th>
    <th>Date</th>
</tr>

<?php while ($row = $result->fetch_assoc()):

    $item_total = $row['unit_price'] * $row['qty'];
    $total_value += $item_total;

    $date = $row['created_at'] ?? 'N/A';
?>

<tr>
    <td><?= htmlspecialchars($row['name']) ?></td>
    <td><?= htmlspecialchars($row['type']) ?></td>
    <td><?= number_format($row['unit_price'], 2) ?></td>
    <td><?= $row['qty'] ?></td>
    <td><?= number_format($item_total, 2) ?></td>
    <td><?= $date ?></td>
</tr>

<?php endwhile; ?>

</table>
</div>

<!-- TOTAL -->
<div class="card">
<h3>Total Stock Value: <?= number_format($total_value, 2) ?> RWF</h3>
</div>

</div>

</body>
</html>