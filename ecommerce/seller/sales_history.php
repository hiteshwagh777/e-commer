<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireSellerLogin();

$seller_id = $_SESSION['seller_id'];
$from = isset($_GET['from']) ? $conn->real_escape_string($_GET['from']) : date('Y-m-01');
$to = isset($_GET['to']) ? $conn->real_escape_string($_GET['to']) : date('Y-m-d');

$sales = $conn->query("SELECT oi.item_id, oi.order_id, oi.product_id, oi.quantity, oi.price, oi.quantity * oi.price as item_total,
    o.order_date, o.status as order_status,
    p.name as product_name,
    u.name as customer_name
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    JOIN products p ON oi.product_id = p.product_id
    JOIN users u ON o.user_id = u.user_id
    WHERE oi.seller_id = $seller_id
    AND DATE(o.order_date) BETWEEN '$from' AND '$to'
    ORDER BY o.order_date DESC");

$summary = $conn->query("SELECT COUNT(DISTINCT oi.order_id) as order_count, SUM(oi.quantity) as total_qty, SUM(oi.quantity * oi.price) as total_revenue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    WHERE oi.seller_id = $seller_id
    AND DATE(o.order_date) BETWEEN '$from' AND '$to'")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales History - Seller</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-chart-line"></i> Track Sales History</h2>
        <form method="GET" class="row g-3 mt-2 mb-4">
            <div class="col-auto"><label>From</label><input type="date" name="from" class="form-control" value="<?php echo $from; ?>"></div>
            <div class="col-auto"><label>To</label><input type="date" name="to" class="form-control" value="<?php echo $to; ?>"></div>
            <div class="col-auto align-bottom"><button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Apply</button></div>
        </form>
        <div class="row mb-4">
            <div class="col-md-4"><div class="card"><div class="card-body text-center"><h5>Orders</h5><h3><?php echo $summary['order_count']; ?></h3></div></div></div>
            <div class="col-md-4"><div class="card"><div class="card-body text-center"><h5>Units Sold</h5><h3><?php echo $summary['total_qty']; ?></h3></div></div></div>
            <div class="col-md-4"><div class="card"><div class="card-body text-center"><h5>Revenue</h5><h3><?php echo formatPrice($summary['total_revenue']); ?></h3></div></div></div>
        </div>
        <div class="card">
            <div class="card-header">Sales (<?php echo date('d M Y', strtotime($from)); ?> - <?php echo date('d M Y', strtotime($to)); ?>)</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr><th>Date</th><th>Order</th><th>Product</th><th>Customer</th><th>Qty</th><th>Amount</th><th>Order Status</th></tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $sales->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d M Y H:i', strtotime($row['order_date'])); ?></td>
                                <td>#<?php echo $row['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                <td><?php echo $row['quantity']; ?></td>
                                <td><?php echo formatPrice($row['item_total']); ?></td>
                                <td><span class="badge status-<?php echo $row['order_status']; ?>"><?php echo ucfirst($row['order_status']); ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
