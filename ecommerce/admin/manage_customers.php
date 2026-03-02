<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = intval($_POST['user_id']);
    $action = $_POST['action'] ?? '';
    if ($action == 'block') {
        $conn->query("UPDATE users SET status = 'blocked' WHERE user_id = $user_id");
    } elseif ($action == 'unblock') {
        $conn->query("UPDATE users SET status = 'active' WHERE user_id = $user_id");
    }
}

$customers = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-users"></i> Manage Customers</h2>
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
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($u = $customers->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $u['user_id']; ?></td>
                                <td><?php echo htmlspecialchars($u['name']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></td>
                                <td><span class="badge status-<?php echo $u['status']; ?>"><?php echo ucfirst($u['status']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="user_id" value="<?php echo $u['user_id']; ?>">
                                        <?php if ($u['status'] == 'active'): ?>
                                            <button type="submit" name="action" value="block" class="btn btn-sm btn-warning" onclick="return confirm('Block this customer?');">Block</button>
                                        <?php else: ?>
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
