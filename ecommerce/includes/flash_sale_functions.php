<?php
// Flash Sales Helper Functions

/**
 * Get active flash sales
 */
function getActiveFlashSales($conn, $limit = null) {
    $now = date('Y-m-d H:i:s');
    $query = "SELECT fs.*, p.name, p.image, p.stock, p.category, s.shop_name 
              FROM flash_sales fs 
              JOIN products p ON fs.product_id = p.product_id 
              JOIN sellers s ON p.seller_id = s.seller_id
              WHERE fs.status = 'active' 
              AND fs.start_time <= ? 
              AND fs.end_time > ?
              AND p.status = 'active'
              AND s.status = 'approved'
              ORDER BY fs.end_time ASC";
    
    if ($limit) {
        $query .= " LIMIT ?";
    }
    
    $stmt = $conn->prepare($query);
    if ($limit) {
        $stmt->bind_param("ssi", $now, $now, $limit);
    } else {
        $stmt->bind_param("ss", $now, $now);
    }
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Get flash sale by product ID
 */
function getFlashSaleByProduct($conn, $product_id) {
    $now = date('Y-m-d H:i:s');
    $query = "SELECT * FROM flash_sales 
              WHERE product_id = ? 
              AND status = 'active' 
              AND start_time <= ? 
              AND end_time > ?
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $product_id, $now, $now);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0 ? $result->fetch_assoc() : null;
}

/**
 * Get flash sale by ID
 */
function getFlashSaleById($conn, $sale_id) {
    $query = "SELECT fs.*, p.name, p.image, p.stock 
              FROM flash_sales fs 
              JOIN products p ON fs.product_id = p.product_id 
              WHERE fs.sale_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $sale_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0 ? $result->fetch_assoc() : null;
}

/**
 * Check if product is in active flash sale
 */
function isProductOnFlashSale($conn, $product_id) {
    return getFlashSaleByProduct($conn, $product_id) !== null;
}

/**
 * Get remaining stock for flash sale
 */
function getFlashSaleRemainingStock($conn, $sale_id) {
    $sale = getFlashSaleById($conn, $sale_id);
    if (!$sale) return 0;
    
    if ($sale['stock_limit'] === null) {
        // No limit, use product stock
        return $sale['stock'];
    }
    
    return max(0, $sale['stock_limit'] - $sale['sold_count']);
}

/**
 * Update flash sale status (called by cron or on page load)
 */
function updateFlashSaleStatuses($conn) {
    $now = date('Y-m-d H:i:s');
    
    // Activate scheduled sales
    $conn->query("UPDATE flash_sales 
                  SET status = 'active' 
                  WHERE status = 'scheduled' 
                  AND start_time <= '$now'");
    
    // Expire active sales
    $conn->query("UPDATE flash_sales 
                  SET status = 'expired' 
                  WHERE status = 'active' 
                  AND end_time <= '$now'");
    
    // Expire sales that reached stock limit
    $conn->query("UPDATE flash_sales 
                  SET status = 'expired' 
                  WHERE status = 'active' 
                  AND stock_limit IS NOT NULL 
                  AND sold_count >= stock_limit");
}

/**
 * Record flash sale purchase
 */
function recordFlashSalePurchase($conn, $sale_id, $user_id, $quantity, $price) {
    // Insert purchase record
    $stmt = $conn->prepare("INSERT INTO flash_sale_purchases (sale_id, user_id, quantity, purchase_price) 
                            VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiid", $sale_id, $user_id, $quantity, $price);
    $stmt->execute();
    
    // Update sold count
    $stmt = $conn->prepare("UPDATE flash_sales SET sold_count = sold_count + ? WHERE sale_id = ?");
    $stmt->bind_param("ii", $quantity, $sale_id);
    $stmt->execute();
    
    // Check if stock limit reached
    updateFlashSaleStatuses($conn);
}

/**
 * Get time remaining for flash sale (in seconds)
 */
function getFlashSaleTimeRemaining($end_time) {
    $now = new DateTime();
    $end = new DateTime($end_time);
    $diff = $end->getTimestamp() - $now->getTimestamp();
    return max(0, $diff);
}

/**
 * Format time remaining as array
 */
function formatTimeRemaining($seconds) {
    $days = floor($seconds / 86400);
    $hours = floor(($seconds % 86400) / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;
    
    return [
        'days' => $days,
        'hours' => $hours,
        'minutes' => $minutes,
        'seconds' => $secs,
        'total_seconds' => $seconds
    ];
}

/**
 * Get seller's flash sales
 */
function getSellerFlashSales($conn, $seller_id, $status = null) {
    $query = "SELECT fs.*, p.name, p.image 
              FROM flash_sales fs 
              JOIN products p ON fs.product_id = p.product_id 
              WHERE p.seller_id = ?";
    
    if ($status) {
        $query .= " AND fs.status = ?";
    }
    
    $query .= " ORDER BY fs.created_at DESC";
    
    $stmt = $conn->prepare($query);
    if ($status) {
        $stmt->bind_param("is", $seller_id, $status);
    } else {
        $stmt->bind_param("i", $seller_id);
    }
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Create flash sale
 */
function createFlashSale($conn, $product_id, $sale_price, $start_time, $end_time, $stock_limit, $seller_id) {
    // Get product original price
    $product = $conn->query("SELECT price FROM products WHERE product_id = $product_id")->fetch_assoc();
    $original_price = $product['price'];
    
    // Calculate discount percentage
    $discount_percentage = round((($original_price - $sale_price) / $original_price) * 100);
    
    // Determine initial status
    $now = date('Y-m-d H:i:s');
    $status = ($start_time <= $now) ? 'active' : 'scheduled';
    
    $stmt = $conn->prepare("INSERT INTO flash_sales 
                            (product_id, original_price, sale_price, discount_percentage, 
                             start_time, end_time, stock_limit, status, created_by) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iddissssi", $product_id, $original_price, $sale_price, $discount_percentage,
                      $start_time, $end_time, $stock_limit, $status, $seller_id);
    
    return $stmt->execute();
}

/**
 * Cancel flash sale
 */
function cancelFlashSale($conn, $sale_id) {
    $stmt = $conn->prepare("UPDATE flash_sales SET status = 'cancelled' WHERE sale_id = ?");
    $stmt->bind_param("i", $sale_id);
    return $stmt->execute();
}
?>
