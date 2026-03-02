<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}
$user_id = $_SESSION['user_id'];
$product_id = intval($_POST['product_id'] ?? 0);
if ($product_id <= 0) {
    echo json_encode(['success' => false]);
    exit;
}
$conn->query("DELETE FROM wishlist WHERE user_id = $user_id AND product_id = $product_id");
echo json_encode(['success' => true]);