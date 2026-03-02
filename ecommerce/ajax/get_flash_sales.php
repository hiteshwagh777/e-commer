<?php
require_once '../config/database.php';
require_once '../includes/flash_sale_functions.php';

header('Content-Type: application/json');

// Update statuses
updateFlashSaleStatuses($conn);

// Get active flash sales
$flash_sales = getActiveFlashSales($conn);

$sales_data = [];
while ($sale = $flash_sales->fetch_assoc()) {
    $remaining_stock = getFlashSaleRemainingStock($conn, $sale['sale_id']);
    $time_remaining = getFlashSaleTimeRemaining($sale['end_time']);
    
    $sales_data[] = [
        'sale_id' => $sale['sale_id'],
        'product_id' => $sale['product_id'],
        'name' => $sale['name'],
        'image' => $sale['image'] ?: 'default.jpg',
        'shop_name' => $sale['shop_name'],
        'original_price' => $sale['original_price'],
        'sale_price' => $sale['sale_price'],
        'discount_percentage' => $sale['discount_percentage'],
        'end_time' => $sale['end_time'],
        'time_remaining' => $time_remaining,
        'stock_limit' => $sale['stock_limit'],
        'sold_count' => $sale['sold_count'],
        'remaining_stock' => $remaining_stock,
        'category' => $sale['category']
    ];
}

echo json_encode([
    'success' => true,
    'sales' => $sales_data,
    'count' => count($sales_data)
]);
?>
