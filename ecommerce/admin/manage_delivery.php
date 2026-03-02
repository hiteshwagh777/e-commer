<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $delivery_id = intval($_POST['delivery_id']);
    $action = $_POST['action'];
    
    if ($action == 'approve') {
        $conn->query("UPDATE delivery_partners SET status = 'approved' WHERE delivery_id = $delivery_id");
    } elseif ($action == 'reject') {
        $conn->query("UPDATE delivery_partners SET status = 'rejected' WHERE delivery_id = $delivery_id");
    } elseif ($action == 'block') {
        $conn->query("UPDATE delivery_partners SET status = 'blocked' WHERE delivery_id = $delivery_id");
    } elseif ($action == 'unblock') {
        $conn->query("UPDATE delivery_partners SET status = 'approved' WHERE delivery_id = $delivery_id");
    }
}

$delivery_partners = $conn->query("SELECT * FROM delivery_partners ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Delivery Partners - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>

    <div class="container-fluid my-4">
        <h2><i class="fas fa-truck"></i> Manage Delivery Partners</h2>
        
        <div class="card mt-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Vehicle</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($dp = $delivery_partners->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $dp['delivery_id']; ?></td>
                                <td><?php echo htmlspecialchars($dp['name']); ?></td>
                                <td><?php echo htmlspecialchars($dp['email']); ?></td>
                                <td><?php echo htmlspecialchars($dp['phone']); ?></td>
                                <td><?php echo htmlspecialchars($dp['vehicle_type'] . ' - ' . $dp['vehicle_number']); ?></td>
                                <td><span class="badge status-<?php echo $dp['status']; ?>"><?php echo ucfirst($dp['status']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($dp['created_at'])); ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="delivery_id" value="<?php echo $dp['delivery_id']; ?>">
                                        <?php if ($dp['status'] == 'pending'): ?>
                                            <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                                            <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger">Reject</button>
                                        <?php elseif ($dp['status'] == 'approved'): ?>
                                            <button type="submit" name="action" value="block" class="btn btn-sm btn-warning" onclick="return confirm('Block this delivery partner?');">Block</button>
                                        <?php elseif ($dp['status'] == 'blocked'): ?>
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
