<?php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-user-shield"></i> Admin Panel</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?php echo $current_page == 'dashboard' ? 'active' : ''; ?>" href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo in_array($current_page, ['manage_customers','manage_sellers','manage_delivery']) ? 'active' : ''; ?>" href="#" data-bs-toggle="dropdown">Users</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="manage_customers.php"><i class="fas fa-users"></i> Customers</a></li>
                        <li><a class="dropdown-item" href="manage_sellers.php"><i class="fas fa-store"></i> Sellers</a></li>
                        <li><a class="dropdown-item" href="manage_delivery.php"><i class="fas fa-truck"></i> Delivery</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo in_array($current_page, ['manage_products','manage_categories','manage_category_requests']) ? 'active' : ''; ?>" href="#" data-bs-toggle="dropdown">Catalog</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="manage_products.php"><i class="fas fa-box"></i> Products</a></li>
                        <li><a class="dropdown-item" href="manage_categories.php"><i class="fas fa-tags"></i> Categories</a></li>
                        <li><a class="dropdown-item" href="manage_category_requests.php"><i class="fas fa-inbox"></i> Category Requests</a></li>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link <?php echo $current_page == 'manage_orders' ? 'active' : ''; ?>" href="manage_orders.php"><i class="fas fa-box"></i> Orders</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $current_page == 'manage_discounts' ? 'active' : ''; ?>" href="manage_discounts.php"><i class="fas fa-tag"></i> Discounts</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $current_page == 'reports' ? 'active' : ''; ?>" href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li class="nav-item"><a class="nav-link <?php echo $current_page == 'manage_content' ? 'active' : ''; ?>" href="manage_content.php"><i class="fas fa-info-circle"></i> About & Contact</a></li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
