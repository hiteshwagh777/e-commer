<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
$userId = $_SESSION['user_id'] ?? null;
$cartCount = $userId ? getCartCount($conn, $userId) : 0;
?>
<nav class="navbar navbar-expand-lg navbar-light bg-light">
  <div class="container">
    <a class="navbar-brand" href="../index.php">MarketPlace</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="../index.php">Shop</a></li>
        <li class="nav-item"><a class="nav-link" href="../cart.php">Cart (<?php echo $cartCount; ?>)</a></li>
        <li class="nav-item"><a class="nav-link" href="../wishlist.php">Wishlist</a></li>
        <li class="nav-item"><a class="nav-link" href="../profile.php">Profile</a></li>
        <li class="nav-item"><a class="nav-link" href="../logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>
