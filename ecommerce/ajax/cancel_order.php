<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit();
}

// Verify order belongs to user
$stmt = $conn->prepare("SELECT order_id, status FROM orders WHERE order_id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}

// Check if order can be cancelled (not delivered or cancelled already)
$cancellable_statuses = ['pending', 'processing'];
if (!in_array($order['status'], $cancellable_statuses)) {
    echo json_encode(['success' => false, 'message' => 'This order cannot be cancelled. Current status: ' . ucfirst($order['status'])]);
    exit();
}

// Start transaction
$conn->begin_transaction();
try {
    // Update order status to cancelled
    $stmt = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE order_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    // Restore product stock from order items
    $stmt = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $items = $stmt->get_result();

    while ($item = $items->fetch_assoc()) {
        $conn->query("UPDATE products SET stock = stock + {$item['quantity']} WHERE product_id = {$item['product_id']}");
    }

    // If wallet payment was used, refund balance
    $order_check = $conn->prepare("SELECT payment_method, total_amount FROM orders WHERE order_id = ?");
    $order_check->bind_param("i", $order_id);
    $order_check->execute();
    $order_info = $order_check->get_result()->fetch_assoc();

    if ($order_info['payment_method'] == 'Wallet') {
        $wallet_check = $conn->query("SHOW TABLES LIKE 'user_wallet'");
        if ($wallet_check && $wallet_check->num_rows > 0) {
            $conn->query("UPDATE user_wallet SET balance = balance + {$order_info['total_amount']} WHERE user_id = $user_id");
            $conn->query("INSERT INTO wallet_transactions (user_id, type, amount, order_id) VALUES ($user_id, 'order_refund', {$order_info['total_amount']}, $order_id)");
        }
    }

    // Update delivery status to cancelled
    $conn->query("UPDATE deliveries SET status = 'cancelled' WHERE order_id = $order_id");

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to cancel order: ' . $e->getMessage()]);
}
?>
