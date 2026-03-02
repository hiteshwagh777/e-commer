<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireSellerLogin();

$seller_id = $_SESSION['seller_id'];

// Get statistics
$stats = $conn->query("SELECT 
    COUNT(DISTINCT p.product_id) as total_products,
    COUNT(DISTINCT oi.order_id) as total_orders,
    COALESCE(SUM(oi.price * oi.quantity), 0) as total_revenue,
    COUNT(DISTINCT CASE WHEN o.status = 'pending' THEN oi.order_id END) as pending_orders
    FROM products p
    LEFT JOIN order_items oi ON p.product_id = oi.product_id
    LEFT JOIN orders o ON oi.order_id = o.order_id
    WHERE p.seller_id = $seller_id")->fetch_assoc();

// Get recent orders
$recent_orders = $conn->query("SELECT o.*, oi.product_id, oi.quantity, oi.price, p.name as product_name, u.name as customer_name
                               FROM orders o
                               JOIN order_items oi ON o.order_id = oi.order_id
                               JOIN products p ON oi.product_id = p.product_id
                               JOIN users u ON o.user_id = u.user_id
                               WHERE oi.seller_id = $seller_id
                               ORDER BY o.order_date DESC
                               LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard - MarketPlace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>

    <div class="container-fluid my-4">
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['seller_name']); ?>!</h2>
        
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-box-open"></i>
                    <h3><?php echo $stats['total_products']; ?></h3>
                    <p>Total Products</p>
                    <a href="products.php" class="btn btn-sm btn-primary">Manage</a>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-shopping-cart"></i>
                    <h3><?php echo $stats['total_orders']; ?></h3>
                    <p>Total Orders</p>
                    <a href="orders.php" class="btn btn-sm btn-primary">View Orders</a>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-rupee-sign"></i>
                    <h3><?php echo formatPrice($stats['total_revenue']); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-clock"></i>
                    <h3><?php echo $stats['pending_orders']; ?></h3>
                    <p>Pending Orders</p>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-history"></i> Recent Orders</h5>
                        <a href="orders.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if ($recent_orders->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Product</th>
                                        <th>Customer</th>
                                        <th>Quantity</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $order['order_id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                                        <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                        <td><?php echo $order['quantity']; ?></td>
                                        <td><?php echo formatPrice($order['price'] * $order['quantity']); ?></td>
                                        <td><span class="badge status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                        <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-center text-muted">No orders yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
