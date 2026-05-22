<?php
// views/staff_dashboard.php

include __DIR__ . '/../includes/header.php';

$conn = new mysqli('127.0.0.1', 'root', '', 'poultry');
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$message = '';

// Fetch only staff-relevant data
$totalChickens = $totalChickens ?? 0;
$dailyEggs = $dailyEggs ?? 0;
$feedInventoryKg = $feedInventoryKg ?? 0;

// Example: Staff can view products and orders but cannot add/update/delete
$productQuery = mysqli_query(
    $conn,
    "SELECT * FROM products ORDER BY id DESC"
);
$products = mysqli_fetch_all($productQuery, MYSQLI_ASSOC);

$orderQuery = mysqli_query(
    $conn,
    "SELECT orders.*, users.name AS customer_name, products.name AS product_name FROM orders LEFT JOIN users ON users.id = orders.user_id LEFT JOIN products ON products.id = orders.product_id ORDER BY orders.id DESC"
);
$orders = mysqli_fetch_all($orderQuery, MYSQLI_ASSOC);
?>

<style>
    body{background:#f4f7fb;font-family:Arial,sans-serif;}
    .dashboard-header{margin-bottom:30px;}
    .dashboard-title{font-size:34px;font-weight:bold;color:#111827;}
    .dashboard-subtitle{margin-top:8px;color:#6b7280;font-size:15px;}
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-bottom:30px;}
    .stat-card{background:white;border-radius:18px;padding:25px;box-shadow:0 4px 18px rgba(0,0,0,0.06);position:relative;overflow:hidden;}
    .stat-card::before{content:'';position:absolute;top:0;left:0;width:100%;height:5px;background:#2563eb;}
    .stat-title{color:#6b7280;font-size:14px;margin-bottom:10px;font-weight:600;}
    .stat-value{font-size:34px;font-weight:bold;color:#111827;}
    .dashboard-grid{display:grid;grid-template-columns:2fr 1fr;gap:25px;margin-bottom:30px;}
    .panel{background:white;border-radius:18px;padding:25px;box-shadow:0 4px 18px rgba(0,0,0,0.06);}
    .panel h2{font-size:22px;margin-bottom:8px;color:#111827;}
    .panel p{color:#6b7280;font-size:14px;margin-bottom:20px;}
    table{width:100%;border-collapse:collapse;margin-bottom:30px;}
    th,td{padding:12px 10px;text-align:left;border-bottom:1px solid #e5e7eb;}
    th{background:#f3f4f6;}
</style>

<div class="dashboard-header">
    <div class="dashboard-title">Staff Dashboard</div>
    <div class="dashboard-subtitle">Welcome, staff! View products and orders below.</div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-title">Total Chickens</div>
        <div class="stat-value"><?php echo $totalChickens; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-title">Daily Eggs</div>
        <div class="stat-value"><?php echo $dailyEggs; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-title">Feed Inventory (kg)</div>
        <div class="stat-value"><?php echo $feedInventoryKg; ?></div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="panel">
        <h2>Products</h2>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Available</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                <tr>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                    <td><?php echo htmlspecialchars($product['price']); ?></td>
                    <td><?php echo htmlspecialchars($product['available_quantity']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="panel">
        <h2>Recent Orders</h2>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Product</th>
                    <th>Customer</th>
                    <th>Quantity</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?php echo htmlspecialchars($order['id']); ?></td>
                    <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                    <td><?php echo htmlspecialchars($order['quantity']); ?></td>
                    <td><?php echo htmlspecialchars($order['status']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
