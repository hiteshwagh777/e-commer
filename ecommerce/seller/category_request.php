<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireSellerLogin();

$seller_id = $_SESSION['seller_id'];
$message = '';
$has_table = $conn->query("SHOW TABLES LIKE 'category_requests'")->num_rows > 0;

if (!$has_table) {
    $conn->query("CREATE TABLE IF NOT EXISTS category_requests (
        request_id INT PRIMARY KEY AUTO_INCREMENT,
        seller_id INT NOT NULL,
        category_name VARCHAR(100) NOT NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        admin_notes VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (seller_id) REFERENCES sellers(seller_id) ON DELETE CASCADE
    )");
    $has_table = $conn->query("SHOW TABLES LIKE 'category_requests'")->num_rows > 0;
}

if ($has_table && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_category'])) {
    $category_name = trim(sanitize($_POST['category_name'] ?? ''));
    if (strlen($category_name) >= 2) {
        $stmt = $conn->prepare("INSERT INTO category_requests (seller_id, category_name, status) VALUES (?, ?, 'pending')");
        $stmt->bind_param("is", $seller_id, $category_name);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Request sent to admin. You will be notified when reviewed.</div>';
        } else {
            $message = '<div class="alert alert-danger">Could not submit request.</div>';
        }
    } else {
        $message = '<div class="alert alert-warning">Enter a valid category name.</div>';
    }
}

$my_requests = $has_table ? $conn->query("SELECT * FROM category_requests WHERE seller_id = $seller_id ORDER BY created_at DESC") : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request New Category - Seller</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-tags"></i> Request Admin for New Product Category</h2>
        <p class="text-muted">Ask admin to add a new category. Once approved, you can use it when adding products.</p>
        <?php echo $message; ?>
        <?php if (!$has_table): ?>
            <div class="alert alert-warning">Category requests table is missing and could not be created automatically.</div>
        <?php else: ?>
            <div class="row mt-4">
                <div class="col-md-5">
                    <div class="card">
                        <div class="card-header">Submit Request</div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="request_category" value="1">
                                <div class="mb-3">
                                    <label>New category name *</label>
                                    <input type="text" name="category_name" class="form-control" placeholder="e.g. Home Appliances" required>
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Request</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="card">
                        <div class="card-header">My Requests</div>
                        <div class="card-body">
                            <?php if ($my_requests && $my_requests->num_rows > 0): ?>
                            <table class="table">
                                <thead><tr><th>Category</th><th>Status</th><th>Date</th></tr></thead>
                                <tbody>
                                    <?php while ($r = $my_requests->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($r['category_name']); ?></td>
                                        <td><span class="badge bg-<?php echo $r['status'] == 'approved' ? 'success' : ($r['status'] == 'rejected' ? 'danger' : 'warning'); ?>"><?php echo ucfirst($r['status']); ?></span></td>
                                        <td><?php echo date('d M Y', strtotime($r['created_at'])); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                            <?php else: ?>
                            <p class="text-muted mb-0">No requests yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
