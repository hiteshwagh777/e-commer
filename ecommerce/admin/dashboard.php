<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

// Get statistics
$stats = [
    'users' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'],
    'sellers' => $conn->query("SELECT COUNT(*) as count FROM sellers WHERE status = 'approved'")->fetch_assoc()['count'],
    'delivery' => $conn->query("SELECT COUNT(*) as count FROM delivery_partners WHERE status = 'approved'")->fetch_assoc()['count'],
    'products' => $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'")->fetch_assoc()['count'],
    'orders' => $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'],
    'revenue' => $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status = 'delivered'")->fetch_assoc()['total'],
    'pending_sellers' => $conn->query("SELECT COUNT(*) as count FROM sellers WHERE status = 'pending'")->fetch_assoc()['count'],
    'pending_delivery' => $conn->query("SELECT COUNT(*) as count FROM delivery_partners WHERE status = 'pending'")->fetch_assoc()['count'],
];

// Recent activities
$recent_orders = $conn->query("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id = u.user_id ORDER BY o.order_date DESC LIMIT 10");
// Analytics data
$monthly_sales = getMonthlySales($conn, 6);
$top_selling = getTopSellingProducts($conn, 6);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MarketPlace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>

    <div class="container-fluid my-4">
        <h2>Admin Dashboard</h2>
        <div class="d-flex flex-wrap gap-2 mt-2">
            <a href="manage_customers.php" class="btn btn-outline-primary btn-sm">Customers</a>
            <a href="manage_sellers.php" class="btn btn-outline-primary btn-sm">Sellers</a>
            <a href="manage_delivery.php" class="btn btn-outline-primary btn-sm">Delivery</a>
            <a href="manage_products.php" class="btn btn-outline-primary btn-sm">Products</a>
            <a href="manage_categories.php" class="btn btn-outline-primary btn-sm">Categories</a>
            <a href="manage_orders.php" class="btn btn-outline-primary btn-sm">Orders</a>
            <a href="manage_discounts.php" class="btn btn-outline-primary btn-sm">Discounts</a>
            <a href="reports.php" class="btn btn-outline-primary btn-sm">Reports</a>
            <a href="manage_content.php" class="btn btn-outline-primary btn-sm">About & Contact</a>
        </div>
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-users"></i>
                    <h3><?php echo $stats['users']; ?></h3>
                    <p>Total Customers</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-store"></i>
                    <h3><?php echo $stats['sellers']; ?></h3>
                    <p>Active Sellers</p>
                    <?php if ($stats['pending_sellers'] > 0): ?>
                    <small class="badge bg-warning"><?php echo $stats['pending_sellers']; ?> Pending</small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-truck"></i>
                    <h3><?php echo $stats['delivery']; ?></h3>
                    <p>Delivery Partners</p>
                    <?php if ($stats['pending_delivery'] > 0): ?>
                    <small class="badge bg-warning"><?php echo $stats['pending_delivery']; ?> Pending</small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-box"></i>
                    <h3><?php echo $stats['products']; ?></h3>
                    <p>Active Products</p>
                </div>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-6">
                <div class="dashboard-card text-center">
                    <i class="fas fa-shopping-cart"></i>
                    <h3><?php echo $stats['orders']; ?></h3>
                    <p>Total Orders</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="dashboard-card text-center">
                    <i class="fas fa-rupee-sign"></i>
                    <h3><?php echo formatPrice($stats['revenue']); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card p-3 mb-3">
                    <h5><i class="fas fa-chart-line"></i> Monthly Sales</h5>
                    <canvas id="salesChart" height="150"></canvas>
                    <div class="mt-2">
                        <strong>Next month (pred): </strong> <?php echo formatPrice(predictNextMonthRevenue($monthly_sales)); ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card p-3 mb-3">
                    <h5><i class="fas fa-fire"></i> Top Selling Products</h5>
                    <canvas id="topProductsChart" height="150"></canvas>
                </div>
            </div>
        </div>

        <div class="row mt-2">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header"><h5><i class="fas fa-history"></i> Recent Orders</h5></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $order['order_id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                        <td><?php echo formatPrice($order['total_amount']); ?></td>
                                        <td><span class="badge status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                        <td><?php echo date('d M Y H:i', strtotime($order['order_date'])); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Prepare data from server
        const monthlyData = <?php echo json_encode($monthly_sales); ?> || [];
        const topSelling = <?php echo json_encode($top_selling); ?> || [];

        // Sales chart
        const months = monthlyData.map(m => m.month);
        const revenue = monthlyData.map(m => parseFloat(m.revenue));

        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Revenue',
                    data: revenue,
                    borderColor: 'rgba(75, 192, 192, 1)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true } }
            }
        });

        // Top products chart
        const topLabels = topSelling.map(p => p.name);
        const topSold = topSelling.map(p => parseInt(p.sold));
        const ctx2 = document.getElementById('topProductsChart').getContext('2d');
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: topLabels,
                datasets: [{
                    label: 'Units Sold',
                    data: topSold,
                    backgroundColor: 'rgba(255, 99, 132, 0.6)'
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'y',
                scales: { x: { beginAtZero: true } }
            }
        });
    </script>
</body>
</html>
