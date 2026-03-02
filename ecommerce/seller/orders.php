<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireSellerLogin();

$seller_id = $_SESSION['seller_id'];
$has_seller_status = $conn->query("SHOW COLUMNS FROM order_items LIKE 'seller_status'")->num_rows > 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_seller_status'])) {
    $item_id = intval($_POST['item_id']);
    $status = $_POST['seller_status'] ?? '';
    if ($has_seller_status && in_array($status, ['pending', 'accepted', 'processing', 'ready_for_delivery'])) {
        $conn->query("UPDATE order_items SET seller_status = '" . $conn->real_escape_string($status) . "' WHERE item_id = $item_id AND seller_id = $seller_id");
    }
    header('Location: orders.php');
    exit;
}

$sel = "o.order_id, o.order_date, o.status as order_status, o.delivery_address, o.total_amount, o.payment_method,
    oi.item_id, oi.product_id, oi.quantity, oi.price" . ($has_seller_status ? ", oi.seller_status" : "") . ",
    p.name as product_name, p.image as product_image,
    u.name as customer_name,
    d.status as delivery_status, d.delivery_partner_id,
    dp.name as delivery_partner_name, dp.phone as delivery_partner_phone";
$orders = $conn->query("SELECT $sel FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN products p ON oi.product_id = p.product_id
    JOIN users u ON o.user_id = u.user_id
    LEFT JOIN deliveries d ON o.order_id = d.order_id
    LEFT JOIN delivery_partners dp ON d.delivery_partner_id = dp.delivery_id
    WHERE oi.seller_id = $seller_id
    ORDER BY o.order_date DESC, oi.item_id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Seller Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-shopping-cart"></i> My Orders</h2>
        <p class="text-muted">View order details, delivery partner info, and update your fulfillment status (Accept → Processing → Ready for Delivery).</p>
        <div class="card mt-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Product</th>
                                <th>Customer</th>
                                <th>Qty</th>
                                <th>Amount</th>
                                <th>Order Status</th>
                                <th>Delivery Partner</th>
                                <?php if ($has_seller_status): ?><th>Your Status</th><?php endif; ?>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $prev_order = null;
                            while ($order = $orders->fetch_assoc()): 
                                $is_new_order = $prev_order !== $order['order_id'];
                                $prev_order = $order['order_id'];
                            ?>
                            <tr>
                                <td>#<?php echo $order['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><?php echo $order['quantity']; ?></td>
                                <td><?php echo formatPrice($order['price'] * $order['quantity']); ?></td>
                                <td><span class="badge status-<?php echo $order['order_status']; ?>"><?php echo ucfirst($order['order_status']); ?></span></td>
                                <td>
                                    <?php if (!empty($order['delivery_partner_name'])): ?>
                                    <small><i class="fas fa-truck"></i> <?php echo htmlspecialchars($order['delivery_partner_name']); ?><br><?php echo htmlspecialchars($order['delivery_partner_phone'] ?? ''); ?></small>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                                <?php if ($has_seller_status): ?>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="update_seller_status" value="1">
                                        <input type="hidden" name="item_id" value="<?php echo $order['item_id']; ?>">
                                        <select name="seller_status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                                            <option value="pending" <?php echo ($order['seller_status'] ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="accepted" <?php echo ($order['seller_status'] ?? '') == 'accepted' ? 'selected' : ''; ?>>Accept order</option>
                                            <option value="processing" <?php echo ($order['seller_status'] ?? '') == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                            <option value="ready_for_delivery" <?php echo ($order['seller_status'] ?? '') == 'ready_for_delivery' ? 'selected' : ''; ?>>Ready for Delivery</option>
                                        </select>
                                    </form>
                                </td>
                                <?php endif; ?>
                                <td><?php echo date('d M Y H:i', strtotime($order['order_date'])); ?></td>
                                <td><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $order['order_id']; ?>">View Details</button></td>
                            </tr>
                            <!-- Order detail modal (one per order; show first occurrence) -->
                            <?php if ($is_new_order): ?>
                            <div class="modal fade" id="detailModal<?php echo $order['order_id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header"><h5 class="modal-title">Order #<?php echo $order['order_id']; ?> Details</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">
                                            <?php
                                            $oid = $order['order_id'];
                                            $items = $conn->query("SELECT oi.*, p.name as product_name FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = $oid AND oi.seller_id = $seller_id");
                                            $ord = $conn->query("SELECT o.*, u.name as customer_name, d.delivery_partner_id, dp.name as dp_name, dp.phone as dp_phone FROM orders o JOIN users u ON o.user_id = u.user_id LEFT JOIN deliveries d ON o.order_id = d.order_id LEFT JOIN delivery_partners dp ON d.delivery_partner_id = dp.delivery_id WHERE o.order_id = $oid")->fetch_assoc();
                                            ?>
                                            <p><strong>Customer:</strong> <?php echo htmlspecialchars($ord['customer_name']); ?></p>
                                            <p><strong>Delivery Address:</strong><br><?php echo nl2br(htmlspecialchars($ord['delivery_address'])); ?></p>
                                            <p><strong>Payment:</strong> <?php echo htmlspecialchars($ord['payment_method'] ?? 'COD'); ?> | <strong>Total:</strong> <?php echo formatPrice($ord['total_amount']); ?></p>
                                            <p><strong>Delivery Partner:</strong> <?php echo !empty($ord['dp_name']) ? htmlspecialchars($ord['dp_name']) . ' - ' . htmlspecialchars($ord['dp_phone'] ?? '') : 'Not assigned'; ?></p>
                                            <hr>
                                            <h6>Your items in this order:</h6>
                                            <table class="table table-sm">
                                                <thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
                                                <tbody>
                                                    <?php while ($i = $items->fetch_assoc()): ?>
                                                    <tr><td><?php echo htmlspecialchars($i['product_name']); ?></td><td><?php echo $i['quantity']; ?></td><td><?php echo formatPrice($i['price']); ?></td><td><?php echo formatPrice($i['quantity'] * $i['price']); ?></td></tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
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
