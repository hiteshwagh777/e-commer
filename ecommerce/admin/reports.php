<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

// Date range filter
$from = isset($_GET['from']) ? $conn->real_escape_string($_GET['from']) : date('Y-m-01');
$to = isset($_GET['to']) ? $conn->real_escape_string($_GET['to']) : date('Y-m-d');

// Sales summary
$sales_result = $conn->query("SELECT COUNT(*) as total_orders, COALESCE(SUM(total_amount), 0) as total_revenue FROM orders WHERE DATE(order_date) BETWEEN '$from' AND '$to' AND status != 'cancelled'");
$sales = $sales_result->fetch_assoc();

// Orders by status
$orders_by_status = $conn->query("SELECT status, COUNT(*) as cnt FROM orders WHERE DATE(order_date) BETWEEN '$from' AND '$to' GROUP BY status");

// Top products by quantity sold
$top_products = $conn->query("SELECT p.name, SUM(oi.quantity) as qty, SUM(oi.quantity * oi.price) as revenue 
    FROM order_items oi JOIN products p ON oi.product_id = p.product_id 
    JOIN orders o ON oi.order_id = o.order_id 
    WHERE DATE(o.order_date) BETWEEN '$from' AND '$to' AND o.status != 'cancelled'
    GROUP BY oi.product_id ORDER BY qty DESC LIMIT 10");

// Recent orders for monitor
$recent_orders = $conn->query("SELECT o.order_id, o.total_amount, o.status, o.order_date, u.name as customer_name 
    FROM orders o JOIN users u ON o.user_id = u.user_id 
    WHERE DATE(o.order_date) BETWEEN '$from' AND '$to' ORDER BY o.order_date DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-chart-bar"></i> Reports & Analytics</h2>
        <form method="GET" class="row g-3 mt-2 mb-4">
            <div class="col-auto"><label>From</label><input type="date" name="from" class="form-control" value="<?php echo $from; ?>"></div>
            <div class="col-auto"><label>To</label><input type="date" name="to" class="form-control" value="<?php echo $to; ?>"></div>
            <div class="col-auto align-bottom"><button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Apply</button></div>
        </form>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">Sales Summary (<?php echo date('d M Y', strtotime($from)); ?> - <?php echo date('d M Y', strtotime($to)); ?>)</div>
                    <div class="card-body">
                        <p><strong>Total Orders:</strong> <?php echo $sales['total_orders']; ?></p>
                        <p><strong>Total Revenue:</strong> <?php echo formatPrice($sales['total_revenue']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">Orders by Status</div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <?php $orders_by_status->data_seek(0); while ($row = $orders_by_status->fetch_assoc()): ?>
                            <li><span class="badge status-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span> <?php echo $row['cnt']; ?></li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">Top Selling Products</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>Product</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
                                <tbody>
                                    <?php while ($p = $top_products->fetch_assoc()): ?>
                                    <tr><td><?php echo htmlspecialchars($p['name']); ?></td><td><?php echo $p['qty']; ?></td><td><?php echo formatPrice($p['revenue']); ?></td></tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">Recent Orders (Monitor)</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>Order</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                                <tbody>
                                    <?php while ($o = $recent_orders->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $o['order_id']; ?></td>
                                        <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
                                        <td><?php echo formatPrice($o['total_amount']); ?></td>
                                        <td><span class="badge status-<?php echo $o['status']; ?>"><?php echo ucfirst($o['status']); ?></span></td>
                                        <td><?php echo date('d M H:i', strtotime($o['order_date'])); ?></td>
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
</body>
</html>
