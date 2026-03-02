<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['seller_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$seller_id = $_SESSION['seller_id'];
$image_id = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;

if ($image_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid image ID']);
    exit();
}

// Check if product_images table exists
$table_check = $conn->query("SHOW TABLES LIKE 'product_images'");
if (!$table_check || $table_check->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Product image feature not available']);
    exit();
}

// Verify image belongs to seller's product
$stmt = $conn->prepare("SELECT pi.image_id, pi.image_path, pi.product_id FROM product_images pi 
                        JOIN products p ON pi.product_id = p.product_id 
                        WHERE pi.image_id = ? AND p.seller_id = ?");
$stmt->bind_param("ii", $image_id, $seller_id);
$stmt->execute();
$image = $stmt->get_result()->fetch_assoc();

if (!$image) {
    echo json_encode(['success' => false, 'message' => 'Image not found or unauthorized']);
    exit();
}

$product_id = $image['product_id'];

$conn->begin_transaction();
try {
    // Delete the image file
    $file_path = '../uploads/products/' . $image['image_path'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }

    // Delete from database
    $stmt = $conn->prepare("DELETE FROM product_images WHERE image_id = ?");
    $stmt->bind_param("i", $image_id);
    $stmt->execute();

    // Rebuild display_order sequence for remaining images
    $stmt = $conn->prepare("SELECT image_id FROM product_images WHERE product_id = ? ORDER BY display_order ASC, image_id ASC");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $remaining = $stmt->get_result();
    
    $order = 0;
    while ($row = $remaining->fetch_assoc()) {
        $stmt = $conn->prepare("UPDATE product_images SET display_order = ? WHERE image_id = ?");
        $stmt->bind_param("ii", $order, $row['image_id']);
        $stmt->execute();
        $order++;
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Image deleted successfully']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to delete image: ' . $e->getMessage()]);
}
?>
