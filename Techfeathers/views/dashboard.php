<?php include __DIR__ . '/../includes/header.php'; ?>


<?php
$conn = new mysqli('127.0.0.1', 'root', '', 'poultry');
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$message = '';
$modal_message = '';
$openOrdersModal = false;

$totalChickens = $totalChickens ?? 0;
$dailyEggs = $dailyEggs ?? 0;
$feedInventoryKg = $feedInventoryKg ?? 0;
$monthlyNetProfit = $monthlyNetProfit ?? 0;

$batches = $batches ?? [];

$eggTrend = $eggTrend ?? [
    'labels' => [],
    'data' => []
];

/* =====================================
   ADD PRODUCT
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $price = (float) $_POST['price'];
    $quantity = (int) $_POST['quantity'];
    $category = mysqli_real_escape_string($conn, $_POST['category']);

    mysqli_query(
        $conn,
        "INSERT INTO products
        (
            name,
            price,
            available_quantity,
            category
        )
        VALUES
        (
            '$name',
            '$price',
            '$quantity',
            '$category'
        )"
    );

    $message = "Product added successfully!";
}

/* =====================================
   UPDATE PRODUCT
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {

    $id = (int) $_POST['id'];

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $price = (float) $_POST['price'];
    $quantity = (int) $_POST['quantity'];
    $category = mysqli_real_escape_string($conn, $_POST['category']);

    mysqli_query(
        $conn,
        "UPDATE products
         SET
            name='$name',
            price='$price',
            available_quantity='$quantity',
            category='$category'
         WHERE id='$id'"
    );

    $message = "Product updated successfully!";
}

/* =====================================
   DELETE PRODUCT
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {

    $id = (int) $_POST['id'];

    mysqli_query(
        $conn,
        "DELETE FROM products
         WHERE id='$id'"
    );

    $message = "Product deleted successfully!";
}

/* =====================================
   UPDATE ORDER
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {

    $id = (int) $_POST['id'];

    $quantity = (int) $_POST['quantity'];

    $status = mysqli_real_escape_string(
        $conn,
        $_POST['status']
    );

    mysqli_query(
        $conn,
        "UPDATE orders
         SET
            quantity='$quantity',
            status='$status'
         WHERE id='$id'"
    );
    $modal_message = "Order updated successfully!";
    $openOrdersModal = true;
}

/* =====================================
   DELETE ORDER
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {

    $id = (int) $_POST['id'];

    mysqli_query(
        $conn,
        "DELETE FROM orders
         WHERE id='$id'"
    );

    $message = "Order deleted successfully!";
}

/* =====================================
   CREATE CUSTOMER
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_customer'])) {

    $name = mysqli_real_escape_string($conn, $_POST['name']);

    // Ensure required columns (email,password) are provided for current schema
    $generatedEmail = 'customer_' . time() . '_' . rand(1000,9999) . '@local';
    $generatedPass = password_hash(bin2hex(random_bytes(6)), PASSWORD_DEFAULT);

    $insertSql = sprintf(
        "INSERT INTO users (email, password, name, role) VALUES ('%s','%s','%s','customer')",
        mysqli_real_escape_string($conn, $generatedEmail),
        mysqli_real_escape_string($conn, $generatedPass),
        $name
    );

    $res = mysqli_query($conn, $insertSql);
    if ($res) {
        $modal_message = "Customer created successfully!";
        $openOrdersModal = true;
    } else {
        $modal_message = "Failed to create customer: " . mysqli_error($conn);
        $openOrdersModal = true;
    }
}

/* =====================================
   CREATE ORDER
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_order'])) {

    $customerId = (int) $_POST['customer_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $productIds = isset($_POST['product_id']) ? (array) $_POST['product_id'] : [];
    $quantities = isset($_POST['quantity']) ? (array) $_POST['quantity'] : [];

    if ($customerId <= 0 || empty($productIds)) {
        $message = "Please select a customer and at least one product.";
    } else {
        $successCount = 0;
        foreach ($productIds as $index => $productId) {
            $productId = (int) $productId;
            $quantity = isset($quantities[$index]) ? (int) $quantities[$index] : 0;
            if ($productId > 0 && $quantity > 0) {
                mysqli_query(
                    $conn,
                    "INSERT INTO orders (user_id, product_id, quantity, status) VALUES ('$customerId', '$productId', '$quantity', '$status')"
                );
                $successCount++;
            }
        }
        if ($successCount > 0) {
            $modal_message = "Order created successfully! ($successCount product(s) added)";
            $openOrdersModal = true;
        } else {
            $modal_message = "No valid products were added to the order.";
            $openOrdersModal = true;
        }
    }
}

/* =====================================
   FETCH PRODUCTS
===================================== */

$productQuery = mysqli_query(
    $conn,
    "SELECT *
     FROM products
     ORDER BY id DESC"
);

$products = mysqli_fetch_all(
    $productQuery,
    MYSQLI_ASSOC
);

/* =====================================
   FETCH ORDERS
===================================== */

$orderQuery = mysqli_query(
    $conn,
    "SELECT
        orders.*,
        users.id AS customer_id,
        users.name AS customer_name,
        users.email AS customer_email,
        products.id AS product_id,
        products.name AS product_name,
        products.price AS product_price
     FROM orders
     LEFT JOIN users
        ON users.id = orders.user_id
     LEFT JOIN products
        ON products.id = orders.product_id
     ORDER BY orders.id DESC"
);

$orders = mysqli_fetch_all(
    $orderQuery,
    MYSQLI_ASSOC
);

/* =====================================
   FETCH CUSTOMERS
===================================== */

$customerQuery = mysqli_query(
    $conn,
    "SELECT id, name FROM users WHERE role='customer' ORDER BY name ASC"
);

if ($customerQuery === false) {
    $customerQuery = mysqli_query(
        $conn,
        "SELECT id, name FROM users WHERE role='customer' ORDER BY name ASC"
    );
}

$customers = mysqli_fetch_all(
    $customerQuery,
    MYSQLI_ASSOC
);

?>

<style>

    body{
        background:#f4f7fb;
        font-family:Arial,sans-serif;
    }

    .dashboard-header{
        margin-bottom:30px;
    }

    .dashboard-title{
        font-size:34px;
        font-weight:bold;
        color:#111827;
    }

    .dashboard-subtitle{
        margin-top:8px;
        color:#6b7280;
        font-size:15px;
    }

    .success-message{
        background:#16a34a;
        color:white;
        padding:14px 18px;
        border-radius:12px;
        margin-bottom:20px;
        font-weight:600;
    }

    .stats-grid{
        display:grid;
        grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
        gap:20px;
        margin-bottom:30px;
    }

    .stat-card{
        background:white;
        border-radius:18px;
        padding:25px;
        box-shadow:0 4px 18px rgba(0,0,0,0.06);
        position:relative;
        overflow:hidden;
    }

    .stat-card::before{
        content:'';
        position:absolute;
        top:0;
        left:0;
        width:100%;
        height:5px;
        background:#2563eb;
    }

    .stat-title{
        color:#6b7280;
        font-size:14px;
        margin-bottom:10px;
        font-weight:600;
    }

    .stat-value{
        font-size:34px;
        font-weight:bold;
        color:#111827;
    }

    .stat-profit{
        color:#16a34a;
    }

    .dashboard-grid{
        display:grid;
        grid-template-columns:2fr 1fr;
        gap:25px;
        margin-bottom:30px;
    }

    .panel{
        background:white;
        border-radius:18px;
        padding:25px;
        box-shadow:0 4px 18px rgba(0,0,0,0.06);
    }

    .panel h2{
        font-size:22px;
        margin-bottom:8px;
        color:#111827;
    }

    .panel p{
        color:#6b7280;
        font-size:14px;
        margin-bottom:20px;
    }

    .quick-info{
        display:flex;
        flex-direction:column;
        gap:18px;
    }

    .info-box{
        background:#f9fafb;
        padding:18px;
        border-radius:14px;
    }

    .info-box h3{
        font-size:15px;
        margin-bottom:8px;
        color:#374151;
    }

    .info-box span{
        font-size:24px;
        font-weight:bold;
        color:#111827;
    }

    .open-modal-btn{
        border:none;
        background:#2563eb;
        color:white;
        padding:14px 18px;
        border-radius:14px;
        cursor:pointer;
        font-weight:700;
        transition:transform 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
        box-shadow:0 12px 24px rgba(37, 99, 235, 0.15);
        min-width:180px;
        width:100%;
        max-width:260px;
        text-align:center;
    }

    .open-modal-btn:hover{
        background:#1d4ed8;
        transform:translateY(-1px);
    }

    .modal{
        display:none;
        position:fixed;
        z-index:9999;
        left:0;
        top:0;
        width:100%;
        height:100%;
        background:rgba(15, 23, 42, 0.45);
        justify-content:center;
        align-items:center;
        padding:20px;
    }

    .modal-content{
        background:#f8fafc;
        width:100%;
        max-width:1100px;
        border-radius:22px;
        padding:28px;
        position:relative;
        max-height:95vh;
        overflow-y:auto;
        box-shadow:0 20px 60px rgba(15, 23, 42, 0.18);
        border:1px solid rgba(148, 163, 184, 0.22);
    }

    .close-btn{
        position:absolute;
        top:18px;
        right:20px;
        font-size:32px;
        cursor:pointer;
        color:#374151;
    }

    .close-btn:hover{
        color:#111827;
    }

    .modal-title{
        font-size:28px;
        font-weight:800;
        margin-bottom:8px;
        color:#111827;
    }

    .modal-subtitle{
        color:#4b5563;
        margin-bottom:24px;
        font-size:15px;
        line-height:1.6;
    }

    .modal-feedback{
        padding:10px 14px;
        border-radius:10px;
        background:linear-gradient(135deg,#ecfeff 0%,#eff6ff 100%);
        border:1px solid rgba(34,197,94,0.12);
        color:#064e3b;
        font-weight:600;
        margin-bottom:12px;
    }

    .modal-table{
        width:100%;
        border-collapse:separate;
        border-spacing:0 10px;
    }

    .modal-table th{
        background:#1f2937;
        color:white;
        text-transform:uppercase;
        letter-spacing:0.04em;
        font-size:12px;
    }

    .modal-table th,
    .modal-table td{
        padding:14px 12px;
        font-size:14px;
        vertical-align:top;
    }

    .modal-table tr{
        background:#ffffff;
        border-radius:16px;
    }

    .modal-table td{
        border:none;
    }

    .input{
        width:100%;
        padding:12px 1px;
        border-radius:12px;
        border:1px solid #e2e8f0;
        outline:none;
        background:#ffffff;
        font-size:14px;
        transition:all 0.2s ease;
    }

    .input:focus{
        border-color:#2563eb;
        box-shadow:0 0 0 3px rgba(37, 99, 235, 0.1);
        background:#f8fafc;
    }

    .form-grid{
        display:grid;
        grid-template-columns:1fr;
        gap:12px;
        margin-bottom:16px;
    }

    .section-card{
        background:linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border-radius:16px;
        padding:24px;
        border:1px solid #e2e8f0;
        box-shadow:0 8px 16px rgba(15, 23, 42, 0.08);
    }

    .section-card h4{
        margin:0 0 16px;
        font-size:16px;
        font-weight:700;
        color:#1f2937;
        text-transform:uppercase;
        letter-spacing:0.03em;
    }

    .modal-grid{
        display:grid;
        grid-template-columns:repeat(auto-fit,minmax(380px,1fr));
        gap:20px;
        margin-bottom:28px;
    }

    .add-btn{
        background:linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color:white;
        border:none;
        padding:14px 14px;
        border-radius:12px;
        cursor:pointer;
        font-weight:700;
        font-size:14px;
        transition:all 0.2s ease;
        box-shadow:0 4px 12px rgba(37, 99, 235, 0.25);
        width:100%;
    }

    .add-btn:hover{
        transform:translateY(-2px);
        box-shadow:0 6px 16px rgba(37, 99, 235, 0.35);
    }

    .add-btn:active{
        transform:translateY(0);
    }

    .action-btn{
        border:none;
        padding:10px 14px;
        border-radius:10px;
        color:white;
        cursor:pointer;
        font-size:12px;
        font-weight:700;
        transition:all 0.2s ease;
    }

    .action-btn:hover{
        transform:translateY(-1px);
        box-shadow:0 2px 8px rgba(0,0,0,0.15);
    }

    .product-row {
        display:grid;
        grid-template-columns:2fr 120px 100px;
        gap:12px;
        align-items:center;
        background:white;
        padding:14px;
        border-radius:12px;
        border:1px solid #e2e8f0;
        transition:all 0.2s ease;
    }

    /* compact styles specific to add-customer form and product controls */
    .add-customer-form .add-btn{
        width:auto;
        padding:10px 16px;
        border-radius:10px;
        box-shadow:0 6px 14px rgba(37,99,235,0.12);
        align-self:start;
    }

    .product-row .delete-btn{
        padding:8px 10px;
        border-radius:8px;
        font-size:12px;
        width:auto;
    }

    .product-row:hover {
        border-color:#cbd5e1;
        box-shadow:0 4px 12px rgba(0,0,0,0.08);
    }

    .create-order-section {
        margin-top:16px;
        padding-top:16px;
        border-top:2px solid #e2e8f0;
    }

    .create-order-section h5 {
        margin:0 0 14px;
        font-size:14px;
        font-weight:700;
        color:#374151;
        text-transform:uppercase;
        letter-spacing:0.05em;
    }

    #productRows {
        display:grid;
        gap:12px;
        margin-bottom:16px;
    }

    .order-buttons {
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:12px;
    }

    @media(max-width:640px) {
        .product-row {
            grid-template-columns:1fr;
        }
        .order-buttons {
            grid-template-columns:1fr;
        }
        .modal-grid {
            grid-template-columns:1fr;
        }
    }

    .save-btn{
        background:linear-gradient(135deg, #16a34a 0%, #15803d 100%);
    }

    .delete-btn{
        background:linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    }

    @media(max-width:900px){

        .dashboard-grid{
            grid-template-columns:1fr;
        }

    }

</style>

<div class="dashboard-header">

    <div class="dashboard-title">
        Poultry Farm Dashboard
    </div>

</div>

<?php if($message): ?>

    <div class="success-message">

        <?= htmlspecialchars($message) ?>

    </div>

<?php endif; ?>


<div class="stats-grid">

    <div class="stat-card">

        <div class="stat-title">
            Total Chickens
        </div>

        <div class="stat-value">
            <?= number_format($totalChickens) ?>
        </div>

    </div>

    <div class="stat-card">

        <div class="stat-title">
            Daily Egg Count
        </div>

        <div class="stat-value">
            <?= number_format($dailyEggs) ?>
        </div>

    </div>

    <div class="stat-card">

        <div class="stat-title">
            Feed Inventory
        </div>

        <div class="stat-value">
            <?= number_format($feedInventoryKg,1) ?> kg
        </div>

    </div>

    <div class="stat-card">

        <div class="stat-title">
            Monthly Profit
        </div>

        <div class="stat-value stat-profit">
            ₱<?= number_format($monthlyNetProfit,2) ?>
        </div>

    </div>

</div>

<!-- MAIN -->

<div class="dashboard-grid">

    <div class="panel">

        <h2>
            Egg Production Trend
        </h2>

        <p>
            Daily collection overview.
        </p>

        <div style="height:300px;">

            <canvas id="eggTrendChart"></canvas>

        </div>

    </div>

    <div class="panel">

        <h2>
            Quick Actions
        </h2>

        <p>
            Manage products and orders.
        </p>

        <div class="quick-info">

            <div class="info-box">

                <h3>
                    Active Batches
                </h3>

                <span>
                    <?= count($batches) ?>
                </span>

            </div>

            <button class="open-modal-btn"
                    id="openProductsModal">

                Manage Products

            </button>

            <button class="open-modal-btn"
                    id="openOrdersModal">

                Manage Orders

            </button>

            
            <button class="open-modal-btn"
                    id="openFeedsModal">
                Manage Feeds Inventory
            </button>
            <?php include __DIR__ . '/feeds_modal.php'; ?>


        </div>

    </div>

</div>

<!-- PRODUCTS MODAL -->

<div class="modal"
     id="productsModal">

    <div class="modal-content">

        <span class="close-btn"
              id="closeProductsModal">

            &times;

        </span>

        <div class="modal-title">
            Products
        </div>

        <div class="modal-subtitle">
            Add, edit, and delete products.
        </div>

        <!-- ADD PRODUCT -->

        <form method="post"
              class="form-grid">

            <input type="hidden"
                   name="add_product"
                   value="1">

            <input class="input"
                   type="text"
                   name="name"
                   placeholder="Product name"
                   required>

            <input class="input"
                   type="number"
                   step="0.01"
                   name="price"
                   placeholder="Price"
                   required>

            <input class="input"
                   type="number"
                   name="quantity"
                   placeholder="Stock"
                   required>

            <select class="input"
                    name="category">

                <option value="eggs">Eggs</option>
                <option value="feed">Feed</option>
                <option value="fertilizer">Fertilizer</option>
                <option value="chicken">Chicken</option>


            </select>

            <button class="add-btn"
                    type="submit">

                Add Product

            </button>

        </form>

        <!-- PRODUCTS TABLE -->

        <div style="overflow-x:auto;">

            <table class="modal-table">

                <thead>

                    <tr>

                        <th>Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Category</th>
                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if(!empty($products)): ?>

                        <?php foreach($products as $product): ?>

                            <tr>

                                <form method="post" action="/Techfeathers/products.php">

                                    <td>

                                        <input type="hidden"
                                               name="update_product"
                                               value="1">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= $product['id'] ?>">

                                        <input class="input"
                                               type="text"
                                               name="name"
                                               value="<?= htmlspecialchars($product['name']) ?>"
                                               required>

                                    </td>

                                    <td>

                                        <input class="input"
                                               type="number"
                                               step="0.01"
                                               name="price"
                                               value="<?= $product['price'] ?>"
                                               required>

                                    </td>

                                    <td>

                                        <input class="input"
                                               type="number"
                                               name="quantity"
                                               value="<?= $product['available_quantity'] ?>"
                                               required>

                                    </td>

                                    <td>

                                        <select class="input"
                                                name="category">

                                            <option value="eggs"
                                                <?= $product['category']=='eggs' ? 'selected' : '' ?>>
                                                Eggs
                                            </option>

                                            <option value="feed"
                                                <?= $product['category']=='feed' ? 'selected' : '' ?>>
                                                Feed
                                            </option>

                                            <option value="fertilizer"
                                                <?= $product['category']=='fertilizer' ? 'selected' : '' ?>>
                                                Fertilizer
                                            </option>

                                            <option value="chicken"
                                                <?= $product['category']=='chicken' ? 'selected' : '' ?>>
                                                Chicken
                                            

                                        </select>

                                    </td>

                                    <td class="action-group">

                                        <button type="submit"
                                                class="action-btn save-btn">

                                            Save

                                        </button>

                                </form>

                                  <form method="post" action="/Techfeathers/products.php"
                                      onsubmit="return confirm('Delete product?')">

                                    <input type="hidden"
                                           name="delete_product"
                                           value="1">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= $product['id'] ?>">

                                    <button type="submit"
                                            class="action-btn delete-btn">

                                        Archive

                                    </button>

                                </form>

                                    </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="5"
                                style="text-align:center;padding:30px;">

                                No products found.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- ORDERS MODAL -->

<div class="modal"
     id="ordersModal">

    <div class="modal-content">

        <span class="close-btn"
              id="closeOrdersModal">

            &times;

        </span>

        <div class="modal-title">
            Orders
        </div>

        <div class="modal-subtitle">
            Add customers, create orders, update order details, and print receipts.
        </div>

        <?php if (!empty($modal_message)): ?>
            <div class="modal-feedback"><?= htmlspecialchars($modal_message) ?></div>
        <?php endif; ?>

        <div class="modal-grid">
            <div class="section-card">
                <h4>Add Customer</h4>
                <form method="post" class="form-grid add-customer-form">
                    <input type="hidden" name="create_customer" value="1">
                    <input class="input" type="text" name="name" placeholder="Customer name" required>
                    <button class="add-btn" type="submit">Save Customer</button>
                </form>
            </div>

            <div class="section-card">
                <h4>Create Order</h4>
                <form method="post" id="createOrderForm" class="form-grid">
                    <input type="hidden" name="create_order" value="1">
                    <select class="input" name="customer_id" required>
                        <option value="">Select customer</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= $customer['id'] ?>"><?= htmlspecialchars($customer['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select class="input" name="status">
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="completed">Completed</option>
                    </select>

                <div class="create-order-section">
                    <h5>Products</h5>
                    <div id="productRows" style="display:grid; gap:12px;">
                        <div class="product-row">
                            <select class="input" name="product_id[]" required>
                                <option value="">Select product</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= $product['id'] ?>"><?= htmlspecialchars($product['name']) ?> - ₱<?= number_format($product['price'], 2) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input class="input" type="number" name="quantity[]" placeholder="Qty" min="1" value="1" required>
                            <button type="button" class="action-btn delete-btn" onclick="removeProductRow(this)">Remove</button>
                        </div>
                    </div>
                    <button type="button" class="add-btn" onclick="addProductRow()" style="margin-top:12px;">+ Add Another Product</button>
                    <button type="submit" class="add-btn save-btn" style="margin-top:12px;">Create Order</button>
                </div>
                </form>
            </div>
        </div>

        <div style="overflow-x:auto;">

            <table class="modal-table">

                <thead>

                    <tr>

                        <th>Customer</th>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Status</th>
                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if(!empty($orders)): ?>

                        <?php foreach($orders as $order): ?>

                            <tr>

                                <form method="post">

                                    <td>

                                        <select class="input" name="customer_id" required>
                                            <?php foreach ($customers as $customer): ?>
                                                <option value="<?= $customer['id'] ?>" <?= $customer['id'] === (int) $order['customer_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($customer['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <input type="hidden"
                                               name="update_order"
                                               value="1">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= $order['id'] ?>">

                                    </td>

                                    <td>

                                        <select class="input" name="product_id" required>
                                            <?php foreach ($products as $product): ?>
                                                <option value="<?= $product['id'] ?>" <?= $product['id'] === (int) $order['product_id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($product['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                    </td>

                                    <td>

                                        <input class="input"
                                               type="number"
                                               name="quantity"
                                               value="<?= $order['quantity'] ?>"
                                               required>

                                    </td>

                                    <td>

                                        <select class="input"
                                                name="status">

                                            <option value="pending"
                                                <?= $order['status']=='pending' ? 'selected' : '' ?>>
                                                Pending
                                            </option>

                                            <option value="approved"
                                                <?= $order['status']=='approved' ? 'selected' : '' ?>>
                                                Approved
                                            </option>

                                            <option value="completed"
                                                <?= $order['status']=='completed' ? 'selected' : '' ?>>
                                                Completed
                                            </option>

                                        </select>

                                    </td>

                                    <td class="action-group">

                                        <button type="submit"
                                                class="action-btn save-btn">

                                            Update

                                        </button>

                                </form>

                                <button type="button"
                                        class="action-btn save-btn"
                                        style="background:#2563eb; color:white;"
                                        data-order='<?= htmlspecialchars(json_encode($order), ENT_QUOTES, 'UTF-8') ?>'
                                        onclick="printReceipt(this)">
                                    Print
                                </button>

                                <form method="post" action="/Techfeathers/dashboard.php"
                                      onsubmit="return confirm('Delete order?')"
                                      style="display:inline; margin-left:8px;">

                                    <input type="hidden"
                                           name="delete_order"
                                           value="1">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= $order['id'] ?>">

                                    <button type="submit"
                                            class="action-btn delete-btn">

                                        Delete

                                    </button>

                                </form>

                                    </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="5"
                                style="text-align:center;padding:30px;">

                                No orders found.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script>

    const labels =
    <?= json_encode($eggTrend['labels'], JSON_HEX_TAG) ?>;

    const data =
    <?= json_encode($eggTrend['data'], JSON_HEX_TAG) ?>;

    new Chart(
        document.getElementById('eggTrendChart'),
        {
            type:'line',

            data:{
                labels,
                datasets:[{
                    label:'Eggs Collected',
                    data,
                    borderColor:'#2563eb',
                    backgroundColor:'rgba(37,99,235,0.1)',
                    borderWidth:3,
                    fill:true,
                    tension:0.4
                }]
            },

            options:{
                responsive:true,
                maintainAspectRatio:false,
                plugins:{
                    legend:{
                        display:false
                    }
                },
                scales:{
                    y:{
                        beginAtZero:true
                    }
                }
            }
        }
    );

    // PRODUCTS MODAL

    const productsModal =
    document.getElementById('productsModal');

    document.getElementById('openProductsModal')
    .onclick = () => {

        productsModal.style.display =
        'flex';

    };

    document.getElementById('closeProductsModal')
    .onclick = () => {

        productsModal.style.display =
        'none';

    };

    // ORDERS MODAL

    const ordersModal =
    document.getElementById('ordersModal');

    document.getElementById('openOrdersModal')
    .onclick = () => {

        ordersModal.style.display =
        'flex';

    };

    document.getElementById('closeOrdersModal')
    .onclick = () => {

        ordersModal.style.display =
        'none';

    };

    function addProductRow() {
        const productRows = document.getElementById('productRows');
        const rowCount = productRows.querySelectorAll('.product-row').length;
        const products = <?= json_encode($products) ?>;
        
        let options = '<option value="">Select product</option>';
        products.forEach(p => {
            options += `<option value="${p.id}">${p.name} - ₱${parseFloat(p.price).toFixed(2)}</option>`;
        });
        
        const newRow = document.createElement('div');
        newRow.className = 'product-row';
        newRow.innerHTML = `
            <select class="input" name="product_id[]" required>${options}</select>
            <input class="input" type="number" name="quantity[]" placeholder="Qty" min="1" value="1" required>
            <button type="button" class="action-btn delete-btn" onclick="removeProductRow(this)">Remove</button>
        `;
        productRows.appendChild(newRow);
    }

    function removeProductRow(button) {
        const productRows = document.getElementById('productRows');
        if (productRows.querySelectorAll('.product-row').length > 1) {
            button.closest('.product-row').remove();
        } else {
            alert('At least one product must remain in the order.');
        }
    }

    function printReceipt(button) {
        const order = JSON.parse(button.getAttribute('data-order'));
        const total = (parseFloat(order.product_price) * parseInt(order.quantity, 10)).toFixed(2);
        const printWindow = window.open('', '_blank');
        printWindow.document.write('<html><head><title>Receipt</title>');
        printWindow.document.write('<style>body{font-family:Arial,sans-serif;padding:24px;}h1{font-size:26px;margin-bottom:16px;}p{margin:8px 0;}table{width:100%;border-collapse:collapse;margin-top:16px;}td{padding:8px;border:1px solid #ddd;}</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write('<h1>Order Receipt</h1>');
        printWindow.document.write('<p><strong>Order ID:</strong> ' + order.id + '</p>');
        printWindow.document.write('<p><strong>Customer:</strong> ' + order.customer_name + '</p>');
        printWindow.document.write('<p><strong>Email:</strong> ' + order.customer_email + '</p>');
        printWindow.document.write('<table><tr><td><strong>Product</strong></td><td>' + order.product_name + '</td></tr>');
        printWindow.document.write('<tr><td><strong>Quantity</strong></td><td>' + order.quantity + '</td></tr>');
        printWindow.document.write('<tr><td><strong>Unit Price</strong></td><td>₱' + parseFloat(order.product_price).toFixed(2) + '</td></tr>');
        printWindow.document.write('<tr><td><strong>Total</strong></td><td>₱' + total + '</td></tr>');
        printWindow.document.write('<tr><td><strong>Status</strong></td><td>' + order.status + '</td></tr></table>');
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
        printWindow.close();
    }

    // CLOSE OUTSIDE

    window.onclick = (e) => {

        if(e.target == productsModal){

            productsModal.style.display =
            'none';

        }

        if(e.target == ordersModal){

            ordersModal.style.display =
            'none';

        }

    };

</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php if (!empty($openOrdersModal)): ?>
    <script>
        // Ensure Orders modal opens after an action that set the flag
        document.getElementById('ordersModal').style.display = 'flex';
    </script>
<?php endif; ?>