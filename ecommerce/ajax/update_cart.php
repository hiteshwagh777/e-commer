<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$cart_id = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

$stmt = $conn->prepare("SELECT c.quantity, p.stock FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.cart_id = ? AND c.user_id = ?");
$stmt->bind_param("ii", $cart_id, $_SESSION['user_id']);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();

if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Item not found']);
    exit();
}

$new_qty = $item['quantity'];
if ($action == 'increase' && $new_qty < $item['stock']) {
    $new_qty++;
} elseif ($action == 'decrease' && $new_qty > 1) {
    $new_qty--;
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

$stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
$stmt->bind_param("ii", $new_qty, $cart_id);
echo json_encode(['success' => $stmt->execute()]);
?>
