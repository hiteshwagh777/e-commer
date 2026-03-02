<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

// Handle delivery assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign'])) {
    $order_id = intval($_POST['order_id']);
    $delivery_partner_id = intval($_POST['delivery_partner_id']);
    $conn->query("UPDATE deliveries SET delivery_partner_id = $delivery_partner_id, status = 'assigned', assigned_at = NOW() WHERE order_id = $order_id");
}
// Handle order status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = $conn->real_escape_string($_POST['status']);
    $allowed = ['pending','processing','shipped','delivered','cancelled'];
    if (in_array($status, $allowed)) {
        $conn->query("UPDATE orders SET status = '$status' WHERE order_id = $order_id");
    }
}

$orders = $conn->query("SELECT o.*, u.name as customer_name, d.status as delivery_status, dp.name as delivery_partner_name
                       FROM orders o 
                       JOIN users u ON o.user_id = u.user_id 
                       LEFT JOIN deliveries d ON o.order_id = d.order_id
                       LEFT JOIN delivery_partners dp ON d.delivery_partner_id = dp.delivery_id
                       ORDER BY o.order_date DESC");

$has_availability = $conn->query("SHOW COLUMNS FROM delivery_partners LIKE 'is_available'");
$delivery_partners_query = "SELECT delivery_id, name FROM delivery_partners WHERE status = 'approved'";
if ($has_availability && $has_availability->num_rows > 0) {
    $delivery_partners_query .= " AND is_available = 1";
}
$delivery_partners = $conn->query($delivery_partners_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>

    <div class="container-fluid my-4">
        <h2><i class="fas fa-box"></i> Manage Orders</h2>
        
        <div class="card mt-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Delivery Status</th>
                                <th>Delivery Partner</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = $orders->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $order['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><?php echo formatPrice($order['total_amount']); ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                        <select name="status" class="form-select form-select-sm" style="width:auto;display:inline-block" onchange="this.form.submit()">
                                            <option value="pending" <?php echo $order['status']=='pending'?'selected':''; ?>>Pending</option>
                                            <option value="processing" <?php echo $order['status']=='processing'?'selected':''; ?>>Processing</option>
                                            <option value="shipped" <?php echo $order['status']=='shipped'?'selected':''; ?>>Shipped</option>
                                            <option value="delivered" <?php echo $order['status']=='delivered'?'selected':''; ?>>Delivered</option>
                                            <option value="cancelled" <?php echo $order['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                                <td><span class="badge status-<?php echo $order['delivery_status']; ?>"><?php echo $order['delivery_status'] ? ucfirst(str_replace('_', ' ', $order['delivery_status'])) : 'N/A'; ?></span></td>
                                <td><?php echo $order['delivery_partner_name'] ?: 'Not Assigned'; ?></td>
                                <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                                <td>
                                    <?php if ($order['delivery_status'] == 'pending'): ?>
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal<?php echo $order['order_id']; ?>">Assign</button>
                                    
                                    <!-- Assign Modal -->
                                    <div class="modal fade" id="assignModal<?php echo $order['order_id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Assign Delivery Partner</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                                        <div class="mb-3">
                                                            <label>Select Delivery Partner</label>
                                                            <select name="delivery_partner_id" class="form-control" required>
                                                                <option value="">Choose...</option>
                                                                <?php 
                                                                $delivery_partners->data_seek(0);
                                                                while ($dp = $delivery_partners->fetch_assoc()): 
                                                                ?>
                                                                <option value="<?php echo $dp['delivery_id']; ?>"><?php echo htmlspecialchars($dp['name']); ?></option>
                                                                <?php endwhile; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                        <button type="submit" name="assign" class="btn btn-primary">Assign</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </td>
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
