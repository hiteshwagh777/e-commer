<?php
$current = basename($_SERVER['PHP_SELF'], '.php');
?>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-store"></i> Seller Panel</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sellerNav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="sellerNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?php echo $current == 'dashboard' ? 'active' : ''; ?>" href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $current == 'products' ? 'active' : ''; ?>" href="products.php"><i class="fas fa-box"></i> Products</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $current == 'orders' ? 'active' : ''; ?>" href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $current == 'sales_history' ? 'active' : ''; ?>" href="sales_history.php"><i class="fas fa-chart-line"></i> Sales History</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $current == 'category_request' ? 'active' : ''; ?>" href="category_request.php"><i class="fas fa-tags"></i> Request Category</a></li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
