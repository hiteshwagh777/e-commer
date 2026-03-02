<?php
// Enhanced Products Section with Filters
// This replaces the "All Products" section in index.php (around line 237-280)
?>

<!-- Products Section with Advanced Filters -->
<div class="container my-5">
    <div class="row">
        <!-- Filter Sidebar -->
        <div class="col-md-3">
            <?php include 'includes/filter_sidebar.php'; ?>
        </div>
        
        <!-- Products Grid -->
        <div class="col-md-9">
            <!-- Sort and Result Info -->
            <div class="result-info">
                <div class="result-count" id="result-count">
                    <?php echo $products->num_rows; ?> products found
                </div>
                <div class="sort-controls">
                    <label for="sort-select"><i class="fas fa-sort"></i> Sort by:</label>
                    <select id="sort-select" class="form-select">
                        <option value="newest">Newest First</option>
                        <option value="price_low">Price: Low to High</option>
                        <option value="price_high">Price: High to Low</option>
                        <option value="name_asc">Name: A-Z</option>
                        <option value="name_desc">Name: Z-A</option>
                        <option value="rating">Highest Rated</option>
                        <option value="popular">Most Popular</option>
                    </select>
                </div>
            </div>
            
            <!-- Active Filters Display -->
            <div id="active-filters" class="active-filters"></div>
            
            <!-- Loading Spinner -->
            <div id="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Loading products...</p>
            </div>
            
            <!-- Products Grid -->
            <div class="row" id="products-grid">
                <?php if ($products->num_rows > 0): ?>
                    <?php while($product = $products->fetch_assoc()): ?>
                    <div class="col-md-4 mb-4 product-item">
                        <div class="product-card">
                            <img src="uploads/products/<?php echo htmlspecialchars($product['image'] ?: 'default.jpg'); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <div class="product-card-body">
                                <h5><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="text-muted small">by <?php echo htmlspecialchars($product['shop_name']); ?></p>
                                <?php if ($product['category']): ?>
                                <span class="badge bg-info mb-2"><?php echo htmlspecialchars($product['category']); ?></span>
                                <?php endif; ?>
                                <?php if (isset($product['average_rating']) && $product['average_rating'] > 0): ?>
                                <div class="mb-2">
                                    <span class="text-warning">★</span> <?php echo number_format($product['average_rating'], 1); ?>
                                    <span class="text-muted small">(<?php echo $product['review_count'] ?? 0; ?>)</span>
                                </div>
                                <?php endif; ?>
                                <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                                <div class="product-stock">
                                    <?php if ($product['stock'] > 0): ?>
                                        <i class="fas fa-check-circle text-success"></i> In Stock (<?php echo $product['stock']; ?>)
                                    <?php else: ?>
                                        <i class="fas fa-times-circle text-danger"></i> Out of Stock
                                    <?php endif; ?>
                                </div>
                                <a href="product_detail.php?id=<?php echo $product['product_id']; ?>" class="btn btn-primary btn-sm w-100 mt-2">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> No products found.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <div id="pagination"></div>
        </div>
    </div>
</div>

<!-- Include Filter JavaScript -->
<script src="js/filters.js"></script>
