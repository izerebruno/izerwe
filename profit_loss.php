<?php
include 'db.php';
include 'auth.php';
requireAdmin();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Profit / Loss - IZERWE SHOP</title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<h1>Profit / Loss Analysis</h1>
<nav>
    <a href="admin_dashboard.php">Dashboard</a> |
    <a href="profit_loss.php">Profit/Loss</a> |
    <a href="admin_profile.php">Update Profile</a> |
    <a href="logout.php">Logout</a>
</nav>
<hr>

<?php
// Fetch products
$products = $conn->query("SELECT id, name, type, unit_price, qty FROM products")->fetch_all(MYSQLI_ASSOC);

// Fetch sales grouped by product
$sales_data = $conn->query("
    SELECT p.id AS product_id, p.name, p.type, SUM(s.qty) AS total_sold_qty, SUM(s.total) AS total_sales
    FROM sales s
    JOIN products p ON s.product_id = p.id
    GROUP BY p.id
")->fetch_all(MYSQLI_ASSOC);

// Prepare arrays for Chart.js
$product_names = [];
$profit_data = [];
$total_profit = 0;

foreach($sales_data as $sale){
    $prod = $conn->query("SELECT unit_price FROM products WHERE id={$sale['product_id']}")->fetch_assoc();
    $cost_price = $prod['unit_price'];
    $profit = $sale['total_sales'] - ($sale['total_sold_qty'] * $cost_price);
    $product_names[] = $sale['name'];
    $profit_data[] = $profit;
    $total_profit += $profit;
}
?>

<h2>Overall Profit / Loss Summary</h2>
<p><strong>Total Profit / Loss:</strong> <?= number_format($total_profit,2) ?> </p>

<!-- Smaller graph container -->
<div style="width:60%; max-width:600px; margin:0 auto;">
    <canvas id="profitChart"></canvas>
</div>

<script>
const ctx = document.getElementById('profitChart').getContext('2d');
const profitChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($product_names) ?>,
        datasets: [{
            label: 'Profit / Loss per Product',
            data: <?= json_encode($profit_data) ?>,
            backgroundColor: <?= json_encode(array_map(fn($p)=>$p>=0?'rgba(46,204,113,0.7)':'rgba(231,76,60,0.7)', $profit_data)) ?>,
            borderColor: 'rgba(0,0,0,0.1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive:true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display:false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Profit/Loss: ' + context.raw.toFixed(2);
                    }
                }
            }
        },
        scales: {
            y: { beginAtZero:true }
        }
    }
});
</script>

</body>
</html>
