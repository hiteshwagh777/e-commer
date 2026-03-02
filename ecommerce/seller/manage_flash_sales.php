<?php
// Seller Flash Sales Management Page
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/flash_sale_functions.php';

// Check if seller is logged in
if (!isset($_SESSION['seller_id'])) {
    header('Location: ../seller_login.php');
    exit;
}

$seller_id = $_SESSION['seller_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_sale'])) {
    $product_id = intval($_POST['product_id']);
    $sale_price = floatval($_POST['sale_price']);
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $stock_limit = !empty($_POST['stock_limit']) ? intval($_POST['stock_limit']) : null;
    
    if (createFlashSale($conn, $product_id, $sale_price, $start_time, $end_time, $stock_limit, $seller_id)) {
        $success_message = "Flash sale created successfully!";
    } else {
        $error_message = "Failed to create flash sale.";
    }
}

// Handle cancellation
if (isset($_GET['cancel']) && isset($_GET['sale_id'])) {
    $sale_id = intval($_GET['sale_id']);
    if (cancelFlashSale($conn, $sale_id)) {
        $success_message = "Flash sale cancelled successfully!";
    }
}

// Update statuses
updateFlashSaleStatuses($conn);

// Get seller's products
$products = $conn->prepare("SELECT product_id, name, price, stock FROM products WHERE seller_id = ? AND status = 'active'");
$products->bind_param("i", $seller_id);
$products->execute();
$seller_products = $products->get_result();

// Get seller's flash sales
$flash_sales = getSellerFlashSales($conn, $seller_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Flash Sales - Seller Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="container my-5">
        <h2><i class="fas fa-bolt"></i> Manage Flash Sales</h2>
        
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
        <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <!-- Create Flash Sale Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h4><i class="fas fa-plus"></i> Create New Flash Sale</h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Product *</label>
                            <select name="product_id" class="form-select" required id="product-select">
                                <option value="">Choose a product...</option>
                                <?php while($product = $seller_products->fetch_assoc()): ?>
                                <option value="<?php echo $product['product_id']; ?>" 
                                        data-price="<?php echo $product['price']; ?>"
                                        data-stock="<?php echo $product['stock']; ?>">
                                    <?php echo htmlspecialchars($product['name']); ?> 
                                    (₹<?php echo number_format($product['price'], 2); ?>, Stock: <?php echo $product['stock']; ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Sale Price *</label>
                            <input type="number" name="sale_price" class="form-control" 
                                   step="0.01" min="1" required id="sale-price">
                            <small class="text-muted">Original: <span id="original-price">-</span> | 
                                   Discount: <span id="discount-percentage">0</span>%</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Time *</label>
                            <input type="datetime-local" name="start_time" class="form-control" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Time *</label>
                            <input type="datetime-local" name="end_time" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Stock Limit (Optional)</label>
                        <input type="number" name="stock_limit" class="form-control" 
                               min="1" placeholder="Leave empty for no limit" id="stock-limit">
                        <small class="text-muted">Product stock: <span id="product-stock">-</span></small>
                    </div>
                    
                    <button type="submit" name="create_sale" class="btn btn-primary">
                        <i class="fas fa-bolt"></i> Create Flash Sale
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Existing Flash Sales -->
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-list"></i> Your Flash Sales</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Original Price</th>
                                <th>Sale Price</th>
                                <th>Discount</th>
                                <th>Period</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($flash_sales->num_rows > 0): ?>
                                <?php while($sale = $flash_sales->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <img src="../uploads/products/<?php echo $sale['image'] ?: 'default.jpg'; ?>" 
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                        <?php echo htmlspecialchars($sale['name']); ?>
                                    </td>
                                    <td>₹<?php echo number_format($sale['original_price'], 2); ?></td>
                                    <td>₹<?php echo number_format($sale['sale_price'], 2); ?></td>
                                    <td><span class="badge bg-success"><?php echo $sale['discount_percentage']; ?>% OFF</span></td>
                                    <td>
                                        <small>
                                            <?php echo date('M d, Y H:i', strtotime($sale['start_time'])); ?><br>
                                            to<br>
                                            <?php echo date('M d, Y H:i', strtotime($sale['end_time'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ($sale['stock_limit']): ?>
                                            <?php echo $sale['sold_count']; ?> / <?php echo $sale['stock_limit']; ?>
                                        <?php else: ?>
                                            No limit
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = [
                                            'scheduled' => 'warning',
                                            'active' => 'success',
                                            'expired' => 'secondary',
                                            'cancelled' => 'danger'
                                        ];
                                        ?>
                                        <span class="badge bg-<?php echo $status_class[$sale['status']]; ?>">
                                            <?php echo ucfirst($sale['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($sale['status'] === 'scheduled' || $sale['status'] === 'active'): ?>
                                        <a href="?cancel=1&sale_id=<?php echo $sale['sale_id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to cancel this flash sale?')">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No flash sales created yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Calculate discount percentage
    const productSelect = document.getElementById('product-select');
    const salePriceInput = document.getElementById('sale-price');
    const originalPriceSpan = document.getElementById('original-price');
    const discountSpan = document.getElementById('discount-percentage');
    const stockSpan = document.getElementById('product-stock');
    const stockLimitInput = document.getElementById('stock-limit');
    
    productSelect.addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        const originalPrice = parseFloat(option.dataset.price);
        const stock = option.dataset.stock;
        
        originalPriceSpan.textContent = '₹' + originalPrice.toFixed(2);
        stockSpan.textContent = stock;
        stockLimitInput.max = stock;
        
        updateDiscount();
    });
    
    salePriceInput.addEventListener('input', updateDiscount);
    
    function updateDiscount() {
        const option = productSelect.options[productSelect.selectedIndex];
        const originalPrice = parseFloat(option.dataset.price);
        const salePrice = parseFloat(salePriceInput.value);
        
        if (originalPrice && salePrice && salePrice < originalPrice) {
            const discount = ((originalPrice - salePrice) / originalPrice) * 100;
            discountSpan.textContent = discount.toFixed(0);
        } else {
            discountSpan.textContent = '0';
        }
    }
    </script>
</body>
</html>
