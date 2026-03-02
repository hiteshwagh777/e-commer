<?php
session_start();
require_once '../config/database.php';
require_once '../includes/review_functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to submit a review']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$review_text = isset($_POST['review_text']) ? trim($_POST['review_text']) : '';

// Validation
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit();
}

if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
    exit();
}

if (empty($review_text) || strlen($review_text) < 10) {
    echo json_encode(['success' => false, 'message' => 'Review must be at least 10 characters']);
    exit();
}

// Check if user already reviewed this product
if (hasUserReviewedProduct($conn, $user_id, $product_id)) {
    echo json_encode(['success' => false, 'message' => 'You have already reviewed this product']);
    exit();
}

// Check if this is a verified purchase
$verified_purchase = hasUserPurchasedProduct($conn, $user_id, $product_id);

// Insert review
$stmt = $conn->prepare("INSERT INTO reviews (product_id, user_id, rating, title, review_text, verified_purchase) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iiissi", $product_id, $user_id, $rating, $title, $review_text, $verified_purchase);

if ($stmt->execute()) {
    $review_id = $conn->insert_id();
    
    // Handle image uploads
    $uploaded_images = [];
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $upload_dir = '../uploads/reviews/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
            if (empty($tmp_name)) continue;
            
            $file_type = $_FILES['images']['type'][$key];
            $file_size = $_FILES['images']['size'][$key];
            
            if (!in_array($file_type, $allowed_types)) {
                continue;
            }
            
            if ($file_size > $max_size) {
                continue;
            }
            
            $extension = pathinfo($_FILES['images']['name'][$key], PATHINFO_EXTENSION);
            $filename = 'review_' . $review_id . '_' . uniqid() . '.' . $extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($tmp_name, $filepath)) {
                $image_path = 'reviews/' . $filename;
                $img_stmt = $conn->prepare("INSERT INTO review_images (review_id, image_path) VALUES (?, ?)");
                $img_stmt->bind_param("is", $review_id, $image_path);
                $img_stmt->execute();
                $uploaded_images[] = $image_path;
            }
        }
    }
    
    // Update product rating
    $rating_data = updateProductRating($conn, $product_id);
    
    echo json_encode([
        'success' => true,
        'message' => 'Review submitted successfully!',
        'review_id' => $review_id,
        'verified_purchase' => $verified_purchase,
        'average_rating' => $rating_data['average_rating'],
        'review_count' => $rating_data['review_count'],
        'uploaded_images' => count($uploaded_images)
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit review. Please try again.']);
}
?>
