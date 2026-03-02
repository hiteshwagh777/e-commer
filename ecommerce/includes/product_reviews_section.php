<?php
// This file should be included in product_detail.php
// Assumes $product_id, $conn, and review functions are available
require_once 'review_functions.php';

// Get reviews
$reviews = getProductReviews($conn, $product_id, 10, 0);
$rating_distribution = getRatingDistribution($conn, $product_id);
$total_reviews = array_sum($rating_distribution);
$average_rating = $product['average_rating'] ?? 0;

// Check if user can review
$can_review = false;
$has_reviewed = false;
if (isset($_SESSION['user_id'])) {
    $can_review = hasUserPurchasedProduct($conn, $_SESSION['user_id'], $product_id);
    $has_reviewed = hasUserReviewedProduct($conn, $_SESSION['user_id'], $product_id);
}
?>

<!-- Reviews Section -->
<div class="container my-5">
    <h2 class="mb-4"><i class="fas fa-star"></i> Customer Reviews</h2>
    
    <!-- Rating Summary -->
    <div class="rating-summary">
        <div class="row">
            <div class="col-md-4">
                <div class="overall-rating">
                    <div class="big-number"><?php echo number_format($average_rating, 1); ?></div>
                    <?php echo renderStarRating($average_rating, 5, false); ?>
                    <div class="total-reviews"><?php echo $total_reviews; ?> reviews</div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="rating-bars">
                    <?php foreach ([5, 4, 3, 2, 1] as $stars): 
                        $count = $rating_distribution[$stars];
                        $percentage = $total_reviews > 0 ? ($count / $total_reviews) * 100 : 0;
                    ?>
                    <div class="rating-bar-item">
                        <div class="star-label"><?php echo $stars; ?> stars</div>
                        <div class="rating-bar">
                            <div class="rating-bar-fill" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                        <div class="rating-bar-count"><?php echo $count; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Write Review Form -->
    <?php if (isset($_SESSION['user_id'])): ?>
        <?php if ($can_review && !$has_reviewed): ?>
        <div class="review-form">
            <h3>Write a Review</h3>
            <form id="review-form" enctype="multipart/form-data">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                <input type="hidden" id="rating-input" name="rating" value="0">
                
                <div class="mb-3">
                    <label class="form-label">Your Rating *</label>
                    <div class="star-input">
                        <label data-rating="1"><i class="far fa-star"></i></label>
                        <label data-rating="2"><i class="far fa-star"></i></label>
                        <label data-rating="3"><i class="far fa-star"></i></label>
                        <label data-rating="4"><i class="far fa-star"></i></label>
                        <label data-rating="5"><i class="far fa-star"></i></label>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="review-title" class="form-label">Review Title</label>
                    <input type="text" class="form-control" id="review-title" name="title" maxlength="200" placeholder="Sum up your experience">
                </div>
                
                <div class="mb-3">
                    <label for="review-text" class="form-label">Your Review *</label>
                    <textarea class="form-control" id="review-text" name="review_text" rows="5" required minlength="10" placeholder="Share your thoughts about this product..."></textarea>
                </div>
                
                <div class="mb-3">
                    <label for="review-images" class="form-label">Add Photos (Optional)</label>
                    <input type="file" class="form-control" id="review-images" name="images[]" accept="image/*" multiple>
                    <small class="text-muted">You can upload up to 5 images (max 5MB each)</small>
                    <div id="image-preview" class="image-upload-preview"></div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Review
                </button>
            </form>
        </div>
        <?php elseif ($has_reviewed): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> You have already reviewed this product. Thank you for your feedback!
        </div>
        <?php else: ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i> You can only review products you have purchased.
        </div>
        <?php endif; ?>
    <?php else: ?>
    <div class="alert alert-info">
        <i class="fas fa-sign-in-alt"></i> Please <a href="login.php">login</a> to write a review.
    </div>
    <?php endif; ?>

    <!-- Reviews List -->
    <div class="reviews-list mt-4">
        <h3 class="mb-4">Customer Reviews (<?php echo count($reviews); ?>)</h3>
        
        <?php if (empty($reviews)): ?>
        <div class="alert alert-secondary text-center">
            <i class="fas fa-comment-slash"></i> No reviews yet. Be the first to review this product!
        </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): 
                $review_images = getReviewImages($conn, $review['review_id']);
                $user_vote = isset($_SESSION['user_id']) ? getUserVote($conn, $_SESSION['user_id'], $review['review_id']) : null;
            ?>
            <div class="review-card">
                <div class="review-header">
                    <div class="review-author">
                        <div class="review-avatar">
                            <?php echo strtoupper(substr($review['user_name'], 0, 1)); ?>
                        </div>
                        <div class="review-author-info">
                            <h5><?php echo htmlspecialchars($review['user_name']); ?></h5>
                            <div class="review-date"><?php echo timeAgo($review['created_at']); ?></div>
                        </div>
                    </div>
                    <?php if ($review['verified_purchase']): ?>
                    <span class="verified-badge">
                        <i class="fas fa-check-circle"></i> Verified Purchase
                    </span>
                    <?php endif; ?>
                </div>
                
                <div class="review-content">
                    <?php echo renderStarRating($review['rating'], 5, false); ?>
                    
                    <?php if ($review['title']): ?>
                    <div class="review-title"><?php echo htmlspecialchars($review['title']); ?></div>
                    <?php endif; ?>
                    
                    <div class="review-text"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></div>
                    
                    <?php if (!empty($review_images)): ?>
                    <div class="review-images">
                        <?php foreach ($review_images as $img): ?>
                        <img src="uploads/<?php echo htmlspecialchars($img['image_path']); ?>" alt="Review image">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                <div class="review-actions">
                    <button class="vote-btn <?php echo $user_vote === 'helpful' ? 'voted' : ''; ?>" 
                            data-review-id="<?php echo $review['review_id']; ?>" 
                            data-vote="helpful">
                        <i class="fas fa-thumbs-up"></i> Helpful (<span class="count"><?php echo $review['helpful_count']; ?></span>)
                    </button>
                    <button class="vote-btn <?php echo $user_vote === 'not_helpful' ? 'voted' : ''; ?>" 
                            data-review-id="<?php echo $review['review_id']; ?>" 
                            data-vote="not_helpful">
                        <i class="fas fa-thumbs-down"></i> Not Helpful
                    </button>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script src="js/reviews.js"></script>
