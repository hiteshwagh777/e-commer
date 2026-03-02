<?php
// Flash Sale Banner Component for Homepage
require_once 'includes/flash_sale_functions.php';

// Update statuses first
updateFlashSaleStatuses($conn);

// Get active flash sales
$flash_sales = getActiveFlashSales($conn, 4); // Limit to 4 for banner
?>

<?php if ($flash_sales->num_rows > 0): ?>
<div class="flash-sale-banner" id="flash-sales-section">
    <div class="container">
        <div class="flash-sale-header">
            <span class="flash-sale-badge">
                <i class="fas fa-bolt"></i> LIMITED TIME OFFER
            </span>
            <h2><i class="fas fa-fire"></i> Flash Sales</h2>
            <p>Hurry! These deals won't last long</p>
        </div>
        
        <div class="row">
            <?php while($sale = $flash_sales->fetch_assoc()): 
                $remaining_stock = getFlashSaleRemainingStock($conn, $sale['sale_id']);
                $stock_percentage = $sale['stock_limit'] ? 
                    (($sale['stock_limit'] - $sale['sold_count']) / $sale['stock_limit']) * 100 : 100;
            ?>
            <div class="col-md-3 mb-4">
                <div class="flash-sale-card">
                    <span class="limited-badge">
                        <i class="fas fa-clock"></i> Limited Time
                    </span>
                    <img src="uploads/products/<?php echo htmlspecialchars($sale['image'] ?: 'default.jpg'); ?>" 
                         alt="<?php echo htmlspecialchars($sale['name']); ?>">
                    <div class="flash-sale-card-body">
                        <h5><?php echo htmlspecialchars($sale['name']); ?></h5>
                        <p class="text-muted small">by <?php echo htmlspecialchars($sale['shop_name']); ?></p>
                        
                        <div class="flash-sale-prices">
                            <div class="flash-sale-price">₹<?php echo number_format($sale['sale_price'], 2); ?></div>
                            <div class="flash-original-price">₹<?php echo number_format($sale['original_price'], 2); ?></div>
                            <span class="flash-discount-badge"><?php echo $sale['discount_percentage']; ?>% OFF</span>
                        </div>
                        
                        <?php if ($sale['stock_limit']): ?>
                        <div class="flash-stock-bar">
                            <div class="flash-stock-label">
                                <span><i class="fas fa-box"></i> Stock</span>
                                <span><?php echo $remaining_stock; ?> / <?php echo $sale['stock_limit']; ?> left</span>
                            </div>
                            <div class="flash-stock-progress">
                                <div class="flash-stock-fill" style="width: <?php echo $stock_percentage; ?>%"></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div id="countdown-<?php echo $sale['sale_id']; ?>" 
                             data-countdown 
                             data-sale-id="<?php echo $sale['sale_id']; ?>"
                             data-end-time="<?php echo $sale['end_time']; ?>">
                        </div>
                        
                        <a href="product_detail.php?id=<?php echo $sale['product_id']; ?>" 
                           class="btn btn-primary w-100 mt-3">
                            <i class="fas fa-shopping-cart"></i> Buy Now
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="flash_sales.php" class="btn btn-outline-light btn-lg">
                <i class="fas fa-bolt"></i> View All Flash Sales
            </a>
        </div>
    </div>
</div>

<script src="js/flash_sales.js"></script>
<?php endif; ?>
