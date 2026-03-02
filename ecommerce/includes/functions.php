<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) || isset($_SESSION['seller_id']) || 
           isset($_SESSION['delivery_id']) || isset($_SESSION['admin_id']);
}

// Check user role
function getUserRole() {
    if (isset($_SESSION['admin_id'])) return 'admin';
    if (isset($_SESSION['seller_id'])) return 'seller';
    if (isset($_SESSION['delivery_id'])) return 'delivery';
    if (isset($_SESSION['user_id'])) return 'customer';
    return null;
}

// Redirect based on role
function redirectToDashboard() {
    $role = getUserRole();
    switch($role) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'seller':
            header("Location: seller/dashboard.php");
            break;
        case 'delivery':
            header("Location: delivery/dashboard.php");
            break;
        case 'customer':
            header("Location: index.php");
            break;
        default:
            header("Location: login.php");
    }
    exit();
}

// Check if customer is logged in
function requireCustomerLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Check if seller is logged in
function requireSellerLogin() {
    if (!isset($_SESSION['seller_id'])) {
        header("Location: login.php?role=seller");
        exit();
    }
}

// Check if delivery partner is logged in
function requireDeliveryLogin() {
    if (!isset($_SESSION['delivery_id'])) {
        header("Location: login.php?role=delivery");
        exit();
    }
}

// Check if admin is logged in
function requireAdminLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: login.php?role=admin");
        exit();
    }
}

// Sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Format price
function formatPrice($price) {
    return '₹' . number_format($price, 2);
}

// Get cart count
function getCartCount($conn, $user_id) {
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['total'] ?? 0;
}

// Get wishlist count (if wishlist table exists)
function getWishlistCount($conn, $user_id) {
    static $exists = null;
    if ($exists === null) $exists = $conn->query("SHOW TABLES LIKE 'wishlist'")->num_rows > 0;
    if (!$exists) return 0;
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['total'] ?? 0;
}

// Get wallet balance (if user_wallet exists)
function getWalletBalance($conn, $user_id) {
    static $wallet_exists = null;
    if ($wallet_exists === null) {
        $wallet_exists = $conn->query("SHOW TABLES LIKE 'user_wallet'")->num_rows > 0;
    }
    if (!$wallet_exists) return 0;
    $stmt = $conn->prepare("SELECT balance FROM user_wallet WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    return $r ? (float)$r['balance'] : 0;
}

// Order status label for customer display
function orderStatusLabel($status) {
    $labels = ['pending' => 'Order Placed', 'processing' => 'Processing', 'shipped' => 'Out for Delivery', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];
    return $labels[$status] ?? ucfirst($status);
}

// ---- Recommendation & Analytics Helpers ----

// Top selling products (by quantity)
function getTopSellingProducts($conn, $limit = 6) {
    $sql = "SELECT p.product_id, p.name, p.price, p.image, SUM(oi.quantity) as sold
            FROM order_items oi
            JOIN products p ON oi.product_id = p.product_id
            GROUP BY oi.product_id
            ORDER BY sold DESC
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    return $rows;
}

// Related products by category (fallback to random in same category)
function getRelatedProducts($conn, $product_id, $limit = 6) {
    $stmt = $conn->prepare("SELECT category FROM products WHERE product_id = ? LIMIT 1");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $cat = $stmt->get_result()->fetch_assoc();
    if (!$cat) return [];
    $category = $cat['category'];
    $sql = "SELECT product_id, name, price, image FROM products WHERE category = ? AND product_id != ? AND status='active' ORDER BY RAND() LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sii', $category, $product_id, $limit);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    return $rows;
}

// Frequently bought together: products that appear in the same orders
function getFrequentlyBoughtTogether($conn, $product_id, $limit = 6) {
    $sql = "SELECT oi2.product_id, p.name, p.price, p.image, COUNT(*) as freq
            FROM order_items oi
            JOIN order_items oi2 ON oi.order_id = oi2.order_id
            JOIN products p ON oi2.product_id = p.product_id
            WHERE oi.product_id = ? AND oi2.product_id != ?
            GROUP BY oi2.product_id
            ORDER BY freq DESC
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iii', $product_id, $product_id, $limit);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    return $rows;
}

// Monthly sales (last N months) - returns array of ['month'=>'YYYY-MM', 'orders'=>int, 'revenue'=>float]
function getMonthlySales($conn, $months = 6) {
    $sql = "SELECT DATE_FORMAT(order_date, '%Y-%m') as month, COUNT(*) as orders, COALESCE(SUM(total_amount),0) as revenue
            FROM orders
            WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY month
            ORDER BY month ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $months);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    return $rows;
}

// Simple prediction: next month revenue using moving average of last N months
function predictNextMonthRevenue($monthlyData, $window = 3) {
    if (empty($monthlyData)) return 0;
    $vals = array_map(function($r){ return (float)$r['revenue']; }, $monthlyData);
    $count = count($vals);
    $start = max(0, $count - $window);
    $slice = array_slice($vals, $start);
    $avg = array_sum($slice) / count($slice);
    return round($avg, 2);
}
?>
