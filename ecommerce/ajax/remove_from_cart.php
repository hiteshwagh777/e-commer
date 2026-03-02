<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$cart_id = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;

$stmt = $conn->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
$stmt->bind_param("ii", $cart_id, $_SESSION['user_id']);
echo json_encode(['success' => $stmt->execute()]);
?>
