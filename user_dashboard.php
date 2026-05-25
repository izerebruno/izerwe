<?php
include 'db.php';
include 'auth.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

// Calculate total stock value for user's purchased items
$total_stock_value = $conn->query("SELECT SUM(unit_price*qty) AS total FROM purchases WHERE added_by=$user_id")->fetch_assoc()['total'] ?? 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard - IZERWE SHOP</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<h1>Welcome, <?= htmlspecialchars($username) ?></h1>

<h2>Add Purchase</h2>
<form method="POST" action="user_add_purchase.php">
    <input type="text" name="name" placeholder="Product Name" required>
    <input type="text" name="type" placeholder="Type" required>
    <input type="number" step="0.01" name="unit_price" placeholder="Unit Price" required>
    <input type="number" name="qty" placeholder="Quantity" required>
    <button type="submit">Add Purchase</button>
</form>

<h2>Purchase History</h2>
<p>Total Stock Value: <?= number_format($total_stock_value,2) ?> </p>

<table class="table">
<tr>
    <th>Name</th>
    <th>Type</th>
    <th>Unit Price</th>
    <th>Quantity</th>
    <th>Date Added</th>
    <th>Total Purchased</th>
    <th>Items Sold</th>
    <th>Action</th>
</tr>

<?php
$purchases = $conn->query("SELECT * FROM purchases WHERE added_by=$user_id ORDER BY added_at DESC")->fetch_all(MYSQLI_ASSOC);

foreach($purchases as $p){
    // Get total sold for this product in sales table
    $product = $conn->query("SELECT id FROM products WHERE name='{$p['product_name']}' AND type='{$p['type']}' LIMIT 1")->fetch_assoc();
    $total_sold = 0;
    if($product){
        $sold = $conn->query("SELECT SUM(qty) AS total_sold FROM sales WHERE product_id={$product['id']}")->fetch_assoc();
        $total_sold = $sold['total_sold'] ?? 0;
    }

    echo "<tr>
        <td contenteditable='true' onBlur=\"updatePurchase({$p['id']},'product_name',this.innerText)\">{$p['product_name']}</td>
        <td contenteditable='true' onBlur=\"updatePurchase({$p['id']},'type',this.innerText)\">{$p['type']}</td>
        <td contenteditable='true' onBlur=\"updatePurchase({$p['id']},'unit_price',this.innerText,'price')\">{$p['unit_price']}</td>
        <td contenteditable='true' onBlur=\"updatePurchase({$p['id']},'qty',this.innerText,'qty')\">{$p['qty']}</td>
        <td>{$p['added_at']}</td>
        <td>".($p['unit_price']*$p['qty'])."</td>
        <td>{$total_sold}</td>
        <td><button onclick='deletePurchase({$p['id']})'>Delete</button></td>
    </tr>";
}
?>
</table>

<script>
function updatePurchase(id, field, value, type='price'){
    fetch('update_purchase.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`id=${id}&field=${field}&value=${value}&type=${type}`
    }).then(res=>res.text()).then(data=>{
        console.log(data);
        location.reload(); // refresh to update totals
    });
}

function deletePurchase(id){
    if(confirm('Are you sure you want to delete this purchase?')){
        fetch('delete_purchase.php',{
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:`id=${id}`
        }).then(res=>res.text()).then(data=>location.reload());
    }
}
</script>
</body>
</html>
