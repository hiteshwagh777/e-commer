<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireCustomerLogin();

$top = getTopSellingProducts($conn, 6);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - MarketPlace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container my-4">
        <h3>Welcome back</h3>
        <p>Recommended & Top Selling</p>

        <div class="row">
            <?php foreach ($top as $p): ?>
            <div class="col-md-4 mb-3">
                <div class="card">
                    <img src="<?php echo '../uploads/products/' . ($p['image'] ?: 'default.jpg.txt'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($p['name']); ?>">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($p['name']); ?></h5>
                        <p class="card-text"><?php echo formatPrice($p['price']); ?></p>
                        <a href="../product_detail.php?id=<?php echo $p['product_id']; ?>" class="btn btn-primary btn-sm">View</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
