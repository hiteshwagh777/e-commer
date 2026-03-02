<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}
if ($conn->query("SHOW TABLES LIKE 'wishlist'")->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Wishlist not available']);
    exit;
}
$user_id = $_SESSION['user_id'];
$product_id = intval($_POST['product_id'] ?? 0);
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit;
}
$stmt = $conn->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)");
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
echo json_encode(['success' => true, 'message' => $stmt->affected_rows ? 'Added to wishlist' : 'Already in wishlist']);