<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$message = '';
$has_req = $conn->query("SHOW TABLES LIKE 'category_requests'")->num_rows > 0;
$has_cat = $conn->query("SHOW TABLES LIKE 'categories'")->num_rows > 0;

if (!$has_req) {
    $conn->query("CREATE TABLE IF NOT EXISTS category_requests (
        request_id INT PRIMARY KEY AUTO_INCREMENT,
        seller_id INT NOT NULL,
        category_name VARCHAR(100) NOT NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        admin_notes VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (seller_id) REFERENCES sellers(seller_id) ON DELETE CASCADE
    )");
    $has_req = $conn->query("SHOW TABLES LIKE 'category_requests'")->num_rows > 0;
}

if ($has_req && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $request_id = intval($_POST['request_id'] ?? 0);
    if ($action == 'approve' && $request_id) {
        $r = $conn->query("SELECT category_name FROM category_requests WHERE request_id = $request_id AND status = 'pending'");
        if ($r && $row = $r->fetch_assoc()) {
            $name = $conn->real_escape_string($row['category_name']);
            if ($has_cat) $conn->query("INSERT IGNORE INTO categories (name) VALUES ('$name')");
            $conn->query("UPDATE category_requests SET status = 'approved' WHERE request_id = $request_id");
            $message = '<div class="alert alert-success">Category request approved.</div>';
        }
    } elseif ($action == 'reject' && $request_id) {
        $conn->query("UPDATE category_requests SET status = 'rejected' WHERE request_id = $request_id");
        $message = '<div class="alert alert-success">Request rejected.</div>';
    }
}

$requests = $has_req ? $conn->query("SELECT cr.*, s.shop_name, s.email FROM category_requests cr JOIN sellers s ON cr.seller_id = s.seller_id ORDER BY cr.created_at DESC") : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Requests - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-tags"></i> Seller Category Requests</h2>
        <?php echo $message; ?>
        <?php if (!$has_req): ?>
            <div class="alert alert-warning">Category requests table is missing and could not be created automatically.</div>
        <?php elseif ($requests && $requests->num_rows > 0): ?>
            <div class="card mt-4">
                <div class="card-body">
                    <table class="table table-hover">
                        <thead>
                            <tr><th>Date</th><th>Category Name</th><th>Seller</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $requests->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['shop_name']); ?> (<?php echo htmlspecialchars($row['email']); ?>)</td>
                                <td><span class="badge bg-<?php echo $row['status'] == 'approved' ? 'success' : ($row['status'] == 'rejected' ? 'danger' : 'warning'); ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                <td>
                                    <?php if ($row['status'] == 'pending'): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="request_id" value="<?php echo $row['request_id']; ?>">
                                        <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                                    </form>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="request_id" value="<?php echo $row['request_id']; ?>">
                                        <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger">Reject</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <p class="text-muted">No category requests.</p>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
