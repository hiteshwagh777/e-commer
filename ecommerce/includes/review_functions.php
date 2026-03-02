<?php
// Review System Helper Functions

/**
 * Get all reviews for a product
 */
function getProductReviews($conn, $product_id, $limit = 10, $offset = 0) {
    $stmt = $conn->prepare("
        SELECT r.*, u.name as user_name, u.email,
               (SELECT COUNT(*) FROM review_votes WHERE review_id = r.review_id AND vote_type = 'helpful') as helpful_count,
               (SELECT COUNT(*) FROM review_images WHERE review_id = r.review_id) as image_count
        FROM reviews r
        JOIN users u ON r.user_id = u.user_id
        WHERE r.product_id = ?
        ORDER BY r.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param("iii", $product_id, $limit, $offset);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get review images
 */
function getReviewImages($conn, $review_id) {
    $stmt = $conn->prepare("SELECT * FROM review_images WHERE review_id = ?");
    $stmt->bind_param("i", $review_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Calculate and update product average rating
 */
function updateProductRating($conn, $product_id) {
    $stmt = $conn->prepare("
        SELECT AVG(rating) as avg_rating, COUNT(*) as review_count 
        FROM reviews 
        WHERE product_id = ?
    ");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    $avg_rating = $result['avg_rating'] ? round($result['avg_rating'], 2) : 0;
    $review_count = $result['review_count'];
    
    $update = $conn->prepare("UPDATE products SET average_rating = ?, review_count = ? WHERE product_id = ?");
    $update->bind_param("dii", $avg_rating, $review_count, $product_id);
    $update->execute();
    
    return ['average_rating' => $avg_rating, 'review_count' => $review_count];
}

/**
 * Get rating distribution for a product
 */
function getRatingDistribution($conn, $product_id) {
    $stmt = $conn->prepare("
        SELECT rating, COUNT(*) as count 
        FROM reviews 
        WHERE product_id = ? 
        GROUP BY rating 
        ORDER BY rating DESC
    ");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    foreach ($result as $row) {
        $distribution[$row['rating']] = $row['count'];
    }
    
    return $distribution;
}

/**
 * Check if user has purchased the product
 */
function hasUserPurchasedProduct($conn, $user_id, $product_id) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'delivered'
    ");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['count'] > 0;
}

/**
 * Check if user has already reviewed the product
 */
function hasUserReviewedProduct($conn, $user_id, $product_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM reviews WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['count'] > 0;
}

/**
 * Get user's vote on a review
 */
function getUserVote($conn, $user_id, $review_id) {
    $stmt = $conn->prepare("SELECT vote_type FROM review_votes WHERE user_id = ? AND review_id = ?");
    $stmt->bind_param("ii", $user_id, $review_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['vote_type'] : null;
}

/**
 * Render star rating HTML
 */
function renderStarRating($rating, $max = 5, $show_number = true) {
    $html = '<div class="star-rating">';
    
    for ($i = 1; $i <= $max; $i++) {
        if ($i <= floor($rating)) {
            $html .= '<i class="fas fa-star"></i>';
        } elseif ($i - $rating < 1 && $i - $rating > 0) {
            $html .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $html .= '<i class="far fa-star"></i>';
        }
    }
    
    if ($show_number) {
        $html .= '<span class="rating-number">' . number_format($rating, 1) . '</span>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Format time ago
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    if ($diff < 2592000) return floor($diff / 604800) . ' weeks ago';
    if ($diff < 31536000) return floor($diff / 2592000) . ' months ago';
    return floor($diff / 31536000) . ' years ago';
}
?>
