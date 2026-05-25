<?php
include 'db.php';
include 'auth.php';
requireAdmin();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - IZERWE SHOP</title>
    <link rel="stylesheet" href="styles.css">
    <script>
        function searchDashboard() {
            const search_type = document.getElementById('search_type').value;
            const search_product_name = document.getElementById('search_product_name').value;
            const start_date = document.getElementById('start_date').value;
            const end_date = document.getElementById('end_date').value;

            const xhr = new XMLHttpRequest();
            xhr.open("GET", "admin_dashboard_ajax.php?search_type=" + encodeURIComponent(search_type) +
                                        "&search_product_name=" + encodeURIComponent(search_product_name) +
                                        "&start_date=" + encodeURIComponent(start_date) +
                                        "&end_date=" + encodeURIComponent(end_date), true);
            xhr.onreadystatechange = function() {
                if(xhr.readyState === 4 && xhr.status === 200){
                    document.getElementById('dashboard_content').innerHTML = xhr.responseText;
                    attachEditableListeners();
                }
            }
            xhr.send();
        }

        function attachEditableListeners(){
            document.querySelectorAll('.editable').forEach(cell => {
                cell.addEventListener('blur', function() {
                    const id = this.dataset.id;
                    const column = this.dataset.column;
                    const type = this.dataset.type;
                    const value = this.innerText;

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'edit_admin.php', true);
                    xhr.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
                    xhr.onreadystatechange = function() {
                        if(xhr.readyState == 4 && xhr.status == 200){
                            searchDashboard(); // Refresh after edit
                        }
                    };
                    xhr.send('id=' + encodeURIComponent(id) + '&column=' + encodeURIComponent(column) + '&value=' + encodeURIComponent(value) + '&type=' + encodeURIComponent(type));
                });
            });
        }

        window.onload = function(){
            searchDashboard();
        }
    </script>
</head>
<body>
<h1>Admin Dashboard</h1>

<nav>
    <a href="admin_dashboard.php">Dashboard</a> |
    <a href="profit_loss.php">Profit/Loss</a> |
    <a href="admin_profile.php">Update Profile</a> |
    <a href="logout.php">Logout</a>
</nav>

<hr>

<h2>Search / Filter</h2>
<form onsubmit="searchDashboard(); return false;">
    <label>Search Type:</label>
    <select id="search_type" onchange="searchDashboard();">
        <option value="">All</option>
        <option value="product">Product</option>
        <option value="sale">Sale</option>
    </select>

    <label>Product Name:</label>
    <input type="text" id="search_product_name" onkeyup="searchDashboard();" placeholder="Enter product name">

    <label>Start Date:</label>
    <input type="date" id="start_date" onchange="searchDashboard();">

    <label>End Date:</label>
    <input type="date" id="end_date" onchange="searchDashboard();">

    <button type="button" onclick="searchDashboard()">Search</button>
    <button type="button" onclick="window.location='admin_dashboard.php'">Reset</button>
</form>

<hr>

<div id="total_stock_summary"></div>
<div id="dashboard_content"></div>

</body>
</html>
