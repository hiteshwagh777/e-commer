<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$message = '';
$has_categories_table = $conn->query("SHOW TABLES LIKE 'categories'")->num_rows > 0;

// Handle product operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action == 'add') {
        $seller_id = intval($_POST['seller_id']);
        $name = sanitize($_POST['name']);
        $description = sanitize($_POST['description']);
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);
        $category = sanitize($_POST['category']);
        $status = $_POST['status'] ?? 'active';
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "../uploads/products/";
            $image = time() . '_' . basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image);
        }
        $stmt = $conn->prepare("INSERT INTO products (seller_id, name, description, price, stock, category, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdisss", $seller_id, $name, $description, $price, $stock, $category, $image, $status);
        if ($stmt->execute()) $message = '<div class="alert alert-success">Product added.</div>';
    } elseif ($action == 'edit') {
        $product_id = intval($_POST['product_id']);
        $name = sanitize($_POST['name']);
        $description = sanitize($_POST['description']);
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);
        $category = sanitize($_POST['category']);
        $status = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "../uploads/products/";
            $image = time() . '_' . basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image);
        }
        if ($image) {
            $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category=?, image=?, status=? WHERE product_id=?");
            $stmt->bind_param("ssdissi", $name, $description, $price, $stock, $category, $image, $status, $product_id);
        } else {
            $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category=?, status=? WHERE product_id=?");
            $stmt->bind_param("ssdissi", $name, $description, $price, $stock, $category, $status, $product_id);
        }
        $stmt->execute();
        $message = '<div class="alert alert-success">Product updated.</div>';
    } elseif ($action == 'delete') {
        $product_id = intval($_POST['product_id']);
        $conn->query("DELETE FROM products WHERE product_id = $product_id");
        $message = '<div class="alert alert-success">Product deleted.</div>';
    }
}

$products = $conn->query("SELECT p.*, s.shop_name FROM products p JOIN sellers s ON p.seller_id = s.seller_id ORDER BY p.created_at DESC");
$sellers = $conn->query("SELECT seller_id, shop_name FROM sellers WHERE status = 'approved'");
$categories_list = $has_categories_table ? $conn->query("SELECT name FROM categories ORDER BY name") : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-box"></i> Manage Products</h2>
        <div class="d-flex justify-content-between align-items-center mt-3">
            <p class="text-muted mb-0">Add, edit or delete any product. Products are linked to sellers.</p>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal"><i class="fas fa-plus"></i> Add Product</button>
        </div>
        <?php echo $message; ?>
        <div class="card mt-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Seller</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($p = $products->fetch_assoc()): ?>
                            <tr>
                                <td><img src="../uploads/products/<?php echo htmlspecialchars($p['image'] ?: 'default.jpg'); ?>" width="50" height="50" style="object-fit:cover" alt=""></td>
                                <td><?php echo htmlspecialchars($p['name']); ?></td>
                                <td><?php echo htmlspecialchars($p['shop_name']); ?></td>
                                <td><?php echo htmlspecialchars($p['category'] ?? '-'); ?></td>
                                <td><?php echo formatPrice($p['price']); ?></td>
                                <td><?php echo $p['stock']; ?></td>
                                <td><span class="badge status-<?php echo $p['status']; ?>"><?php echo ucfirst($p['status']); ?></span></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $p['product_id']; ?>"><i class="fas fa-edit"></i></button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?php echo $p['product_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <!-- Edit Modal -->
                            <div class="modal fade" id="editModal<?php echo $p['product_id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header"><h5 class="modal-title">Edit Product</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <form method="POST" enctype="multipart/form-data">
                                            <div class="modal-body">
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="product_id" value="<?php echo $p['product_id']; ?>">
                                                <div class="row">
                                                    <div class="col-md-6"><div class="mb-3"><label>Product Name *</label><input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($p['name']); ?>" required></div></div>
                                                    <div class="col-md-6"><div class="mb-3"><label>Category</label>
                                                        <?php if ($has_categories_table && $categories_list): ?>
                                                        <select name="category" class="form-control"><option value="">-- Select --</option><?php $categories_list->data_seek(0); while($c = $categories_list->fetch_assoc()): ?><option value="<?php echo htmlspecialchars($c['name']); ?>" <?php echo ($p['category'] ?? '') == $c['name'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option><?php endwhile; ?></select>
                                                        <?php else: ?><input type="text" name="category" class="form-control" value="<?php echo htmlspecialchars($p['category'] ?? ''); ?>"><?php endif; ?>
                                                    </div></div>
                                                </div>
                                                <div class="mb-3"><label>Description</label><textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($p['description'] ?? ''); ?></textarea></div>
                                                <div class="row">
                                                    <div class="col-md-4"><div class="mb-3"><label>Price (₹) *</label><input type="number" step="0.01" name="price" class="form-control" value="<?php echo $p['price']; ?>" required></div></div>
                                                    <div class="col-md-4"><div class="mb-3"><label>Stock</label><input type="number" name="stock" class="form-control" value="<?php echo $p['stock']; ?>"></div></div>
                                                    <div class="col-md-4"><div class="mb-3"><label>Status</label><select name="status" class="form-control"><option value="active" <?php echo $p['status']=='active'?'selected':''; ?>>Active</option><option value="inactive" <?php echo $p['status']=='inactive'?'selected':''; ?>>Inactive</option></select></div></div>
                                                </div>
                                                <div class="mb-3"><label>New image (optional)</label><input type="file" name="image" class="form-control" accept="image/*"></div>
                                            </div>
                                            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Update</button></div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Product Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Product</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3"><label>Seller *</label><select name="seller_id" class="form-control" required><option value="">Select seller</option><?php $sellers->data_seek(0); while($s = $sellers->fetch_assoc()): ?><option value="<?php echo $s['seller_id']; ?>"><?php echo htmlspecialchars($s['shop_name']); ?></option><?php endwhile; ?></select></div>
                        <div class="row">
                            <div class="col-md-6"><div class="mb-3"><label>Product Name *</label><input type="text" name="name" class="form-control" required></div></div>
                            <div class="col-md-6"><div class="mb-3"><label>Category</label><?php if ($has_categories_table && $categories_list): ?><select name="category" class="form-control"><option value="">-- Select --</option><?php $categories_list->data_seek(0); while($c = $categories_list->fetch_assoc()): ?><option value="<?php echo htmlspecialchars($c['name']); ?>"><?php echo htmlspecialchars($c['name']); ?></option><?php endwhile; ?></select><?php else: ?><input type="text" name="category" class="form-control" placeholder="e.g. Electronics"><?php endif; ?></div></div>
                        </div>
                        <div class="mb-3"><label>Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                        <div class="row">
                            <div class="col-md-4"><div class="mb-3"><label>Price (₹) *</label><input type="number" step="0.01" name="price" class="form-control" required></div></div>
                            <div class="col-md-4"><div class="mb-3"><label>Stock</label><input type="number" name="stock" class="form-control" value="0"></div></div>
                            <div class="col-md-4"><div class="mb-3"><label>Image</label><input type="file" name="image" class="form-control" accept="image/*"></div></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Add Product</button></div>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
