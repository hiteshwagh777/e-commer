<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Get filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$categories = isset($_GET['categories']) ? $_GET['categories'] : [];
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 999999;
$in_stock_only = isset($_GET['in_stock']) && $_GET['in_stock'] === 'true';
$sort_by = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'newest';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Build WHERE conditions
$where_conditions = ["p.status = 'active'", "s.status = 'approved'"];
$params = [];
$types = "";

// Search filter
if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = &$search_param;
    $params[] = &$search_param;
    $types .= "ss";
}

// Category filter (multi-select)
if (!empty($categories) && is_array($categories)) {
    $category_placeholders = implode(',', array_fill(0, count($categories), '?'));
    $where_conditions[] = "p.category IN ($category_placeholders)";
    foreach ($categories as &$cat) {
        $params[] = &$cat;
        $types .= "s";
    }
}

// Price range filter
$where_conditions[] = "p.price BETWEEN ? AND ?";
$params[] = &$min_price;
$params[] = &$max_price;
$types .= "dd";

// Stock filter
if ($in_stock_only) {
    $where_conditions[] = "p.stock > 0";
}

$where_clause = implode(" AND ", $where_conditions);

// Determine ORDER BY clause
$order_by = "p.created_at DESC"; // default: newest
switch ($sort_by) {
    case 'price_low':
        $order_by = "p.price ASC";
        break;
    case 'price_high':
        $order_by = "p.price DESC";
        break;
    case 'name_asc':
        $order_by = "p.name ASC";
        break;
    case 'name_desc':
        $order_by = "p.name DESC";
        break;
    case 'rating':
        $order_by = "p.average_rating DESC, p.review_count DESC";
        break;
    case 'popular':
        $order_by = "p.review_count DESC, p.average_rating DESC";
        break;
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM products p 
                JOIN sellers s ON p.seller_id = s.seller_id 
                WHERE $where_clause";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_products = $count_stmt->get_result()->fetch_assoc()['total'];

// Get products with pagination
$query = "SELECT p.*, s.shop_name FROM products p 
          JOIN sellers s ON p.seller_id = s.seller_id 
          WHERE $where_clause 
          ORDER BY $order_by 
          LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);
$params[] = &$per_page;
$params[] = &$offset;
$types .= "ii";

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = [
        'product_id' => $row['product_id'],
        'name' => $row['name'],
        'description' => substr($row['description'], 0, 100),
        'price' => $row['price'],
        'image' => $row['image'] ?: 'default.jpg',
        'stock' => $row['stock'],
        'category' => $row['category'],
        'shop_name' => $row['shop_name'],
        'average_rating' => $row['average_rating'] ?? 0,
        'review_count' => $row['review_count'] ?? 0
    ];
}

// Calculate pagination
$total_pages = ceil($total_products / $per_page);

echo json_encode([
    'success' => true,
    'products' => $products,
    'total_products' => $total_products,
    'current_page' => $page,
    'total_pages' => $total_pages,
    'per_page' => $per_page
]);
?>
