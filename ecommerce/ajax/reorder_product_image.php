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
$direction = isset($_POST['direction']) ? $_POST['direction'] : '';

if ($image_id <= 0 || !in_array($direction, ['up', 'down'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

// Check if product_images table exists
$table_check = $conn->query("SHOW TABLES LIKE 'product_images'");
if (!$table_check || $table_check->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Product image feature not available']);
    exit();
}

// Verify image belongs to seller's product
$stmt = $conn->prepare("SELECT pi.image_id, pi.product_id FROM product_images pi 
                        JOIN products p ON pi.product_id = p.product_id 
                        WHERE pi.image_id = ? AND p.seller_id = ?");
$stmt->bind_param("ii", $image_id, $seller_id);
$stmt->execute();
$current_image = $stmt->get_result()->fetch_assoc();

if (!$current_image) {
    echo json_encode(['success' => false, 'message' => 'Image not found or unauthorized']);
    exit();
}

$product_id = $current_image['product_id'];

// Get all images for this product ordered by display_order
$stmt = $conn->prepare("SELECT image_id FROM product_images WHERE product_id = ? ORDER BY display_order ASC, image_id ASC");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$images_result = $stmt->get_result();

$images_array = [];
while ($img = $images_result->fetch_assoc()) {
    $images_array[] = $img['image_id'];
}

// Find current position
$current_pos = array_search($image_id, $images_array);

if ($current_pos === false) {
    echo json_encode(['success' => false, 'message' => 'Image not found in sequence']);
    exit();
}

// Calculate new position based on direction
$new_pos = null;
if ($direction == 'up' && $current_pos > 0) {
    $new_pos = $current_pos - 1;
} elseif ($direction == 'down' && $current_pos < count($images_array) - 1) {
    $new_pos = $current_pos + 1;
} else {
    echo json_encode(['success' => false, 'message' => 'Cannot move image in that direction']);
    exit();
}

// Swap positions in array
$temp = $images_array[$current_pos];
$images_array[$current_pos] = $images_array[$new_pos];
$images_array[$new_pos] = $temp;

// Update all display_order values with new sequence (0-based)
$conn->begin_transaction();
try {
    foreach ($images_array as $order => $img_id) {
        $stmt = $conn->prepare("UPDATE product_images SET display_order = ? WHERE image_id = ?");
        $stmt->bind_param("ii", $order, $img_id);
        $stmt->execute();
    }
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Image position updated successfully']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to reorder image: ' . $e->getMessage()]);
}
?>
