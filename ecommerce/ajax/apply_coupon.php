<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}
$code = strtoupper(trim(sanitize($_POST['code'] ?? '')));
$subtotal = floatval($_POST['subtotal'] ?? 0);
if (empty($code) || $subtotal <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}
$has_discounts = $conn->query("SHOW TABLES LIKE 'discounts'")->num_rows > 0;
if (!$has_discounts) {
    echo json_encode(['success' => false, 'message' => 'No discount system']);
    exit;
}
$stmt = $conn->prepare("SELECT * FROM discounts WHERE code = ? AND status = 'active'");
$stmt->bind_param("s", $code);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();
if (!$d) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon']);
    exit;
}
if ($d['min_order_amount'] > 0 && $subtotal < $d['min_order_amount']) {
    echo json_encode(['success' => false, 'message' => 'Minimum order amount ₹' . number_format($d['min_order_amount'], 2) . ' required']);
    exit;
}
if ($d['start_date'] && $d['start_date'] > date('Y-m-d')) {
    echo json_encode(['success' => false, 'message' => 'Coupon not yet valid']);
    exit;
}
if ($d['end_date'] && $d['end_date'] < date('Y-m-d')) {
    echo json_encode(['success' => false, 'message' => 'Coupon expired']);
    exit;
}
if ($d['max_uses'] !== null && ($d['used_count'] ?? 0) >= $d['max_uses']) {
    echo json_encode(['success' => false, 'message' => 'Coupon limit reached']);
    exit;
}
$discount = 0;
if ($d['type'] === 'percentage') {
    $discount = min($subtotal * ($d['value'] / 100), $subtotal);
} else {
    $discount = min((float)$d['value'], $subtotal);
}
echo json_encode(['success' => true, 'discount' => round($discount, 2), 'code' => $d['code'], 'message' => 'Coupon applied! You save ₹' . number_format($discount, 2)]);