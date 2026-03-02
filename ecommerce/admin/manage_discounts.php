<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$message = '';
$has_table = $conn->query("SHOW TABLES LIKE 'discounts'")->num_rows > 0;
if (!$has_table) {
    $message = '<div class="alert alert-warning">Run <code>database_admin_addon.sql</code> to enable discounts.</div>';
} else {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        if ($action == 'add') {
            $code = strtoupper(trim(sanitize($_POST['code'])));
            $type = $_POST['type'] === 'fixed' ? 'fixed' : 'percentage';
            $value = floatval($_POST['value']);
            $min_order = floatval($_POST['min_order'] ?? 0);
            $start = !empty($_POST['start_date']) ? $conn->real_escape_string($_POST['start_date']) : null;
            $end = !empty($_POST['end_date']) ? $conn->real_escape_string($_POST['end_date']) : null;
            $max_uses = !empty($_POST['max_uses']) ? intval($_POST['max_uses']) : null;
            $status = $_POST['status'] ?? 'active';
            $s = $start ? "'$start'" : 'NULL';
            $e = $end ? "'$end'" : 'NULL';
            $m = $max_uses !== null ? $max_uses : 'NULL';
            $conn->query("INSERT INTO discounts (code, type, value, min_order_amount, start_date, end_date, max_uses, status) VALUES ('" . $conn->real_escape_string($code) . "', '$type', $value, $min_order, $s, $e, $m, '$status')");
            $message = '<div class="alert alert-success">Discount added.</div>';
        } elseif ($action == 'toggle') {
            $id = intval($_POST['discount_id']);
            $conn->query("UPDATE discounts SET status = IF(status = 'active', 'inactive', 'active') WHERE discount_id = $id");
            $message = '<div class="alert alert-success">Discount updated.</div>';
        } elseif ($action == 'delete') {
            $id = intval($_POST['discount_id']);
            $conn->query("DELETE FROM discounts WHERE discount_id = $id");
            $message = '<div class="alert alert-success">Discount deleted.</div>';
        }
    }
    $discounts = $has_table ? $conn->query("SELECT * FROM discounts ORDER BY created_at DESC") : null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Discounts - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-tag"></i> Manage Discounts & Offers</h2>
        <?php echo $message; ?>
        <?php if ($has_table): ?>
        <div class="d-flex justify-content-end mt-3"><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="fas fa-plus"></i> Add Discount</button></div>
        <div class="card mt-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Start</th><th>End</th><th>Uses</th><th>Status</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($discounts): while ($d = $discounts->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($d['code']); ?></strong></td>
                                <td><?php echo ucfirst($d['type']); ?></td>
                                <td><?php echo $d['type'] === 'percentage' ? $d['value'] . '%' : formatPrice($d['value']); ?></td>
                                <td><?php echo formatPrice($d['min_order_amount']); ?></td>
                                <td><?php echo $d['start_date'] ? date('d M Y', strtotime($d['start_date'])) : '-'; ?></td>
                                <td><?php echo $d['end_date'] ? date('d M Y', strtotime($d['end_date'])) : '-'; ?></td>
                                <td><?php echo ($d['used_count'] ?? 0) . (($d['max_uses'] ?? '') !== '' ? ' / ' . $d['max_uses'] : ''); ?></td>
                                <td><span class="badge bg-<?php echo $d['status'] === 'active' ? 'success' : 'secondary'; ?>"><?php echo ucfirst($d['status']); ?></span></td>
                                <td>
                                    <form method="POST" class="d-inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="discount_id" value="<?php echo $d['discount_id']; ?>"><button type="submit" class="btn btn-sm btn-outline-warning">Toggle</button></form>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this discount?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="discount_id" value="<?php echo $d['discount_id']; ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
                                </td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="modal fade" id="addModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Add Discount / Offer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form method="POST">
                        <div class="modal-body">
                            <input type="hidden" name="action" value="add">
                            <div class="mb-3"><label>Coupon Code *</label><input type="text" name="code" class="form-control" required placeholder="e.g. SAVE20"></div>
                            <div class="row">
                                <div class="col-md-6"><div class="mb-3"><label>Type</label><select name="type" class="form-control"><option value="percentage">Percentage</option><option value="fixed">Fixed Amount</option></select></div></div>
                                <div class="col-md-6"><div class="mb-3"><label>Value *</label><input type="number" step="0.01" name="value" class="form-control" required></div></div>
                            </div>
                            <div class="mb-3"><label>Min Order Amount (₹)</label><input type="number" step="0.01" name="min_order" class="form-control" value="0"></div>
                            <div class="row">
                                <div class="col-md-6"><div class="mb-3"><label>Start Date</label><input type="date" name="start_date" class="form-control"></div></div>
                                <div class="col-md-6"><div class="mb-3"><label>End Date</label><input type="date" name="end_date" class="form-control"></div></div>
                            </div>
                            <div class="mb-3"><label>Max Uses (leave empty for unlimited)</label><input type="number" name="max_uses" class="form-control"></div>
                            <div class="mb-3"><label>Status</label><select name="status" class="form-control"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Add</button></div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
