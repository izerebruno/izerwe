<?php
include 'db.php';
include 'auth.php';
requireLogin();

$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    die("Product not found");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sell Product</title>
</head>
<body>

<h2>Sell Product</h2>

<p><b>Name:</b> <?= htmlspecialchars($product['name']) ?></p>
<p><b>Type:</b> <?= htmlspecialchars($product['type']) ?></p>
<p><b>Available Qty:</b> <?= $product['qty'] ?></p>
<p><b>Purchase Price:</b> <?= number_format($product['unit_price'],2) ?> RWF</p>

<hr>

<form method="POST" action="sell.php">
    <input type="hidden" name="id" value="<?= $product['id'] ?>">

    <label>Quantity to Sell</label><br>
    <input type="number" name="qty" min="1" max="<?= $product['qty'] ?>" required><br><br>

    <label>Selling Price (per unit)</label><br>
    <input type="number" step="0.01" name="sell_price" required><br><br>

    <button type="submit">Complete Sale</button>
</form>

<br>
<a href="index.php">Back</a>

</body>
</html>
