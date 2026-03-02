<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireDeliveryLogin();

$delivery_id = $_SESSION['delivery_id'];

$has_availability = $conn->query("SHOW COLUMNS FROM delivery_partners LIKE 'is_available'");
$availability_value = 1;
if ($has_availability && $has_availability->num_rows > 0) {
    $availability_row = $conn->query("SELECT is_available FROM delivery_partners WHERE delivery_id = $delivery_id")->fetch_assoc();
    $availability_value = (int)($availability_row['is_available'] ?? 1);
}

// Get statistics
$stats = $conn->query("SELECT 
    COUNT(*) as total_deliveries,
    COUNT(CASE WHEN status = 'delivered' THEN 1 END) as completed,
    COUNT(CASE WHEN status IN ('assigned', 'accepted', 'picked', 'out_for_delivery') THEN 1 END) as active,
    COALESCE(SUM(CASE WHEN status = 'delivered' THEN delivery_charge END), 0) as total_earnings
    FROM deliveries WHERE delivery_partner_id = $delivery_id")->fetch_assoc();

// Get pending/active deliveries
$deliveries = $conn->query("SELECT d.*, o.order_id, o.total_amount, o.delivery_address, u.name as customer_name, u.phone as customer_phone,
                           GROUP_CONCAT(DISTINCT CONCAT(s.name, ' - ', s.phone) SEPARATOR ', ') as seller_contacts
                           FROM deliveries d 
                           JOIN orders o ON d.order_id = o.order_id 
                           JOIN users u ON o.user_id = u.user_id 
                           LEFT JOIN order_items oi ON oi.order_id = o.order_id
                           LEFT JOIN sellers s ON oi.seller_id = s.seller_id
                           WHERE d.delivery_partner_id = $delivery_id 
                           AND d.status NOT IN ('delivered')
                           GROUP BY d.delivery_task_id
                           ORDER BY d.assigned_at DESC");

// Get delivery history
$history = $conn->query("SELECT d.*, o.order_id, o.total_amount, u.name as customer_name, u.phone as customer_phone,
                        GROUP_CONCAT(DISTINCT CONCAT(s.name, ' - ', s.phone) SEPARATOR ', ') as seller_contacts
                        FROM deliveries d 
                        JOIN orders o ON d.order_id = o.order_id 
                        JOIN users u ON o.user_id = u.user_id 
                        LEFT JOIN order_items oi ON oi.order_id = o.order_id
                        LEFT JOIN sellers s ON oi.seller_id = s.seller_id
                        WHERE d.delivery_partner_id = $delivery_id 
                        AND d.status = 'delivered'
                        GROUP BY d.delivery_task_id
                        ORDER BY d.delivered_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Partner Dashboard - MarketPlace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-shipping-fast"></i> Delivery Panel</a>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link active" href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="container-fluid my-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['delivery_name']); ?>!</h2>
            <?php if ($has_availability && $has_availability->num_rows > 0): ?>
            <form method="POST" action="toggle_availability.php" class="d-flex align-items-center gap-2">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="availabilitySwitch" name="is_available" value="1" <?php echo $availability_value ? 'checked' : ''; ?> onchange="this.form.submit()">
                    <label class="form-check-label" for="availabilitySwitch">Available</label>
                </div>
            </form>
            <?php endif; ?>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-box"></i>
                    <h3><?php echo $stats['total_deliveries']; ?></h3>
                    <p>Total Deliveries</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-check-circle"></i>
                    <h3><?php echo $stats['completed']; ?></h3>
                    <p>Completed</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-truck"></i>
                    <h3><?php echo $stats['active']; ?></h3>
                    <p>Active Deliveries</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dashboard-card text-center">
                    <i class="fas fa-rupee-sign"></i>
                    <h3><?php echo formatPrice($stats['total_earnings']); ?></h3>
                    <p>Total Earnings</p>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header"><h5><i class="fas fa-tasks"></i> Active Deliveries</h5></div>
                    <div class="card-body">
                        <?php if ($deliveries->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Address</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Contact</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($del = $deliveries->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $del['order_id']; ?></td>
                                        <td><?php echo htmlspecialchars($del['customer_name']); ?><br><small><?php echo htmlspecialchars($del['customer_phone']); ?></small></td>
                                        <td><?php echo htmlspecialchars(substr($del['delivery_address'], 0, 50)) . '...'; ?></td>
                                        <td><?php echo formatPrice($del['total_amount']); ?></td>
                                        <td><span class="badge status-<?php echo $del['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $del['status'])); ?></span></td>
                                        <td>
                                            <div>
                                                <small>Customer: <a href="tel:<?php echo htmlspecialchars($del['customer_phone']); ?>"><?php echo htmlspecialchars($del['customer_phone']); ?></a></small>
                                            </div>
                                            <?php if (!empty($del['seller_contacts'])): ?>
                                            <div>
                                                <small>Sellers: <?php echo htmlspecialchars($del['seller_contacts']); ?></small>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" action="update_delivery.php" class="d-inline">
                                                <input type="hidden" name="task_id" value="<?php echo $del['delivery_task_id']; ?>">
                                                <?php if ($del['status'] == 'assigned'): ?>
                                                    <button type="submit" name="action" value="accept" class="btn btn-sm btn-success">Accept</button>
                                                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger">Reject</button>
                                                <?php elseif ($del['status'] == 'accepted'): ?>
                                                    <button type="submit" name="action" value="picked" class="btn btn-sm btn-info">Mark Picked</button>
                                                <?php elseif ($del['status'] == 'picked'): ?>
                                                    <button type="submit" name="action" value="out_for_delivery" class="btn btn-sm btn-warning">Out for Delivery</button>
                                                <?php elseif ($del['status'] == 'out_for_delivery'): ?>
                                                    <button type="submit" name="action" value="delivered" class="btn btn-sm btn-primary">Mark Delivered</button>
                                                <?php endif; ?>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-center text-muted">No active deliveries</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header"><h5><i class="fas fa-history"></i> Delivery History</h5></div>
                    <div class="card-body">
                        <?php if ($history->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Amount</th>
                                        <th>Earning</th>
                                        <th>Delivered At</th>
                                        <th>Contact</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($h = $history->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $h['order_id']; ?></td>
                                        <td><?php echo htmlspecialchars($h['customer_name']); ?></td>
                                        <td><?php echo formatPrice($h['total_amount']); ?></td>
                                        <td><?php echo formatPrice($h['delivery_charge']); ?></td>
                                        <td><?php echo $h['delivered_at'] ? date('d M Y, h:i A', strtotime($h['delivered_at'])) : '—'; ?></td>
                                        <td>
                                            <div>
                                                <small>Customer: <a href="tel:<?php echo htmlspecialchars($h['customer_phone']); ?>"><?php echo htmlspecialchars($h['customer_phone']); ?></a></small>
                                            </div>
                                            <?php if (!empty($h['seller_contacts'])): ?>
                                            <div>
                                                <small>Sellers: <?php echo htmlspecialchars($h['seller_contacts']); ?></small>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-center text-muted">No completed deliveries yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
