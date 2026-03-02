<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$message = '';
$has_table = $conn->query("SHOW TABLES LIKE 'categories'")->num_rows > 0;
if (!$has_table) {
    $message = '<div class="alert alert-warning">Run <code>database_admin_addon.sql</code> to enable categories. Until then, categories are free text on products.</div>';
} else {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        if ($action == 'add') {
            $name = trim(sanitize($_POST['name']));
            if ($name !== '') {
                $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->bind_param("s", $name);
                if ($stmt->execute()) $message = '<div class="alert alert-success">Category added.</div>';
                else $message = '<div class="alert alert-danger">Category already exists or error.</div>';
            }
        } elseif ($action == 'delete') {
            $id = intval($_POST['category_id']);
            $res = $conn->query("SELECT name FROM categories WHERE category_id = $id");
            if ($res && $row = $res->fetch_assoc()) {
                $name = $conn->real_escape_string($row['name']);
                $conn->query("UPDATE products SET category = NULL WHERE category = '$name'");
            }
            $conn->query("DELETE FROM categories WHERE category_id = $id");
            $message = '<div class="alert alert-success">Category removed. Products using it are now uncategorized.</div>';
        }
    }
    $categories = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM products WHERE category = c.name) as product_count FROM categories c ORDER BY c.name");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-tags"></i> Manage Product Categories</h2>
        <?php echo $message; ?>
        <?php if ($has_table): ?>
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">Add Category</div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="add">
                            <div class="mb-3"><label>Category Name</label><input type="text" name="name" class="form-control" required></div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">Existing Categories</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Name</th><th>Products</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php while ($c = $categories->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                                        <td><?php echo $c['product_count']; ?></td>
                                        <td>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Remove this category? Products will become uncategorized.');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="category_id" value="<?php echo $c['category_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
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
        </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
