<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $seller_id = intval($_POST['seller_id']);
    $action = $_POST['action'];
    
    if ($action == 'approve') {
        $conn->query("UPDATE sellers SET status = 'approved' WHERE seller_id = $seller_id");
    } elseif ($action == 'reject') {
        $conn->query("UPDATE sellers SET status = 'rejected' WHERE seller_id = $seller_id");
    } elseif ($action == 'block') {
        $conn->query("UPDATE sellers SET status = 'blocked' WHERE seller_id = $seller_id");
    } elseif ($action == 'unblock') {
        $conn->query("UPDATE sellers SET status = 'approved' WHERE seller_id = $seller_id");
    }
}

$sellers = $conn->query("SELECT * FROM sellers ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sellers - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>

    <div class="container-fluid my-4">
        <h2><i class="fas fa-store"></i> Manage Sellers</h2>
        
        <div class="card mt-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Shop Name</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($seller = $sellers->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $seller['seller_id']; ?></td>
                                <td><?php echo htmlspecialchars($seller['name']); ?></td>
                                <td><?php echo htmlspecialchars($seller['email']); ?></td>
                                <td><?php echo htmlspecialchars($seller['shop_name']); ?></td>
                                <td><?php echo htmlspecialchars($seller['phone']); ?></td>
                                <td><span class="badge status-<?php echo $seller['status']; ?>"><?php echo ucfirst($seller['status']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($seller['created_at'])); ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="seller_id" value="<?php echo $seller['seller_id']; ?>">
                                        <?php if ($seller['status'] == 'pending'): ?>
                                            <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                                            <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger">Reject</button>
                                        <?php elseif ($seller['status'] == 'approved'): ?>
                                            <button type="submit" name="action" value="block" class="btn btn-sm btn-warning" onclick="return confirm('Block this seller?');">Block</button>
                                        <?php elseif ($seller['status'] == 'blocked'): ?>
                                            <button type="submit" name="action" value="unblock" class="btn btn-sm btn-success">Unblock</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
