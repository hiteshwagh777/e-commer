<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireSellerLogin();

$seller_id = $_SESSION['seller_id'];
$message = '';

// Handle product operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add') {
            $name = sanitize($_POST['name']);
            $description = sanitize($_POST['description']);
            $price = floatval($_POST['price']);
            $stock = intval($_POST['stock']);
            $category = sanitize($_POST['category']);
            
            $image = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $target_dir = "../uploads/products/";
                $image = time() . '_' . basename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image);
            }
            
            $stmt = $conn->prepare("INSERT INTO products (seller_id, name, description, price, stock, category, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issdiis", $seller_id, $name, $description, $price, $stock, $category, $image);
            if ($stmt->execute()) {
                $product_id = $conn->insert_id;
                
                // Handle multiple images (only if product_images table exists)
                if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                    // Check if product_images table exists
                    $table_check = $conn->query("SHOW TABLES LIKE 'product_images'");
                    if ($table_check && $table_check->num_rows > 0) {
                        $target_dir = "../uploads/products/";
                        $is_primary = 1;
                        $display_order = 0;
                        
                        foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                            if ($_FILES['images']['error'][$key] == 0) {
                                $filename = time() . '_' . $key . '_' . basename($_FILES['images']['name'][$key]);
                                if (move_uploaded_file($tmp_name, $target_dir . $filename)) {
                                    $img_stmt = $conn->prepare("INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (?, ?, ?, ?)");
                                    $img_stmt->bind_param("isii", $product_id, $filename, $is_primary, $display_order);
                                    $img_stmt->execute();
                                    $is_primary = 0;
                                    $display_order++;
                                }
                            }
                        }
                        $message = "<div class='alert alert-success'>Product added successfully with multiple images!</div>";
                    } else {
                        $message = "<div class='alert alert-info'>Product added! To enable multiple images, run the database migration: database_multi_image.sql</div>";
                    }
                } else {
                    $message = "<div class='alert alert-success'>Product added successfully!</div>";
                }
            }
        } elseif ($_POST['action'] == 'edit') {
            $product_id = intval($_POST['product_id']);
            $name = sanitize($_POST['name']);
            $description = sanitize($_POST['description']);
            $price = floatval($_POST['price']);
            $stock = intval($_POST['stock']);
            $category = sanitize($_POST['category']);
            $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';
            $image_sql = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $target_dir = "../uploads/products/";
                $image = time() . '_' . basename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image);
                $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category=?, image=?, status=? WHERE product_id=? AND seller_id=?");
                $stmt->bind_param("ssdisssii", $name, $description, $price, $stock, $category, $image, $status, $product_id, $seller_id);
            } else {
                $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category=?, status=? WHERE product_id=? AND seller_id=?");
                $stmt->bind_param("ssdissii", $name, $description, $price, $stock, $category, $status, $product_id, $seller_id);
            }
            $stmt->execute();
            
            // Handle multiple images (only if product_images table exists)
            if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                // Check if product_images table exists
                $table_check = $conn->query("SHOW TABLES LIKE 'product_images'");
                if ($table_check && $table_check->num_rows > 0) {
                    $target_dir = "../uploads/products/";
                    $result = $conn->query("SELECT MAX(display_order) as max_order FROM product_images WHERE product_id = $product_id");
                    $max_row = $result->fetch_assoc();
                    $display_order = ($max_row['max_order'] ?? -1) + 1;
                    
                    foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['images']['error'][$key] == 0) {
                            $filename = time() . '_' . $key . '_' . basename($_FILES['images']['name'][$key]);
                            if (move_uploaded_file($tmp_name, $target_dir . $filename)) {
                                $img_stmt = $conn->prepare("INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (?, ?, 0, ?)");
                                $img_stmt->bind_param("isi", $product_id, $filename, $display_order);
                                $img_stmt->execute();
                                $display_order++;
                            }
                        }
                    }
                }
            }
            
            $message = "<div class='alert alert-success'>Product updated!</div>";
        } elseif ($_POST['action'] == 'update_stock') {
            $product_id = intval($_POST['product_id']);
            $stock = intval($_POST['stock']);
            if ($stock >= 0) {
                $conn->query("UPDATE products SET stock = $stock WHERE product_id = $product_id AND seller_id = $seller_id");
                $message = "<div class='alert alert-success'>Stock updated!</div>";
            }
        } elseif ($_POST['action'] == 'delete') {
            $product_id = intval($_POST['product_id']);
            $conn->query("DELETE FROM products WHERE product_id = $product_id AND seller_id = $seller_id");
            $message = "<div class='alert alert-success'>Product deleted!</div>";
        }
    }
}

// Get all products
$products = $conn->query("SELECT * FROM products WHERE seller_id = $seller_id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Products - Seller Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>

    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-box"></i> My Products</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                <i class="fas fa-plus"></i> Add New Product
            </button>
        </div>

        <?php echo $message; ?>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($product = $products->fetch_assoc()): ?>
                            <tr>
                                <td><img src="../uploads/products/<?php echo $product['image'] ?: 'default.jpg'; ?>" width="50" height="50" style="object-fit: cover;"></td>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                <td><?php echo formatPrice($product['price']); ?></td>
                                <td>
                                    <form method="POST" class="d-inline" style="max-width:80px">
                                        <input type="hidden" name="action" value="update_stock">
                                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                        <input type="number" name="stock" class="form-control form-control-sm d-inline" value="<?php echo $product['stock']; ?>" min="0" style="width:60px">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync"></i></button>
                                    </form>
                                </td>
                                <td><span class="badge status-<?php echo $product['status']; ?>"><?php echo ucfirst($product['status']); ?></span></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $product['product_id']; ?>"><i class="fas fa-edit"></i></button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <!-- Edit Product Modal -->
                            <div class="modal fade" id="editModal<?php echo $product['product_id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header"><h5 class="modal-title">Edit Product &amp; Stock</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <form method="POST" enctype="multipart/form-data">
                                            <div class="modal-body">
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                                <div class="row">
                                                    <div class="col-md-6"><div class="mb-3"><label>Product Name *</label><input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required></div></div>
                                                    <div class="col-md-6"><div class="mb-3"><label>Category *</label><input type="text" name="category" class="form-control" value="<?php echo htmlspecialchars($product['category'] ?? ''); ?>" required></div></div>
                                                </div>
                                                <div class="mb-3"><label>Description</label><textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea></div>
                                                <div class="row">
                                                    <div class="col-md-4"><div class="mb-3"><label>Price (₹) *</label><input type="number" step="0.01" name="price" class="form-control" value="<?php echo $product['price']; ?>" required></div></div>
                                                    <div class="col-md-4"><div class="mb-3"><label>Stock *</label><input type="number" name="stock" class="form-control" value="<?php echo $product['stock']; ?>" min="0" required></div></div>
                                                    <div class="col-md-4"><div class="mb-3"><label>Status</label><select name="status" class="form-control"><option value="active" <?php echo $product['status']=='active'?'selected':''; ?>>Active</option><option value="inactive" <?php echo $product['status']=='inactive'?'selected':''; ?>>Inactive</option></select></div></div>
                                                </div>
                                                <div class="mb-3"><label>New image (optional)</label><input type="file" name="image" class="form-control" accept="image/*"></div>
                                                <?php
                                                // Display existing images with delete buttons
                                                $table_check = $conn->query("SHOW TABLES LIKE 'product_images'");
                                                if ($table_check && $table_check->num_rows > 0) {
                                                    $existing_images = $conn->prepare("SELECT image_id, image_path, is_primary FROM product_images WHERE product_id = ? ORDER BY display_order ASC");
                                                    $existing_images->bind_param("i", $product['product_id']);
                                                    $existing_images->execute();
                                                    $img_result = $existing_images->get_result();
                                                    
                                                    if ($img_result->num_rows > 0) {
                                                        echo '<div class="mb-3"><label><strong>Existing Images (Drag or use arrows to reorder)</strong></label>';
                                                        echo '<div class="row g-2">';
                                                        $pos = 1;
                                                        $total = $img_result->num_rows;
                                                        $img_result->data_seek(0);
                                                        while ($img = $img_result->fetch_assoc()) {
                                                            echo '<div class="col-md-3">';
                                                            echo '<div class="card position-relative" style="overflow:visible;">';
                                                            echo '<img src="../uploads/products/' . htmlspecialchars($img['image_path']) . '" class="card-img" style="height:100px; object-fit:cover;" />';
                                                            echo '<div class="position-absolute top-0 start-0 p-1"><span class="badge bg-info">Position ' . $pos . '</span></div>';
                                                            if ($img['is_primary']) {
                                                                echo '<small class="badge bg-success position-absolute top-0 end-0 m-1">Primary</small>';
                                                            }
                                                            echo '<div class="position-absolute bottom-0 start-0 w-100 d-flex gap-1 p-1">';
                                                            if ($pos > 1) {
                                                                echo '<button type="button" class="btn btn-xs btn-info move-image-btn" data-image-id="' . $img['image_id'] . '" data-direction="up" title="Move up"><i class="fas fa-arrow-up"></i></button>';
                                                            }
                                                            if ($pos < $total) {
                                                                echo '<button type="button" class="btn btn-xs btn-info move-image-btn" data-image-id="' . $img['image_id'] . '" data-direction="down" title="Move down"><i class="fas fa-arrow-down"></i></button>';
                                                            }
                                                            echo '</div>';
                                                            echo '<button type="button" class="btn btn-sm btn-danger position-absolute bottom-0 end-0 delete-image-btn m-1" data-image-id="' . $img['image_id'] . '" data-product-id="' . $product['product_id'] . '" title="Delete image">';
                                                            echo '<i class="fas fa-trash"></i></button></div></div>';
                                                            $pos++;
                                                        }
                                                        echo '</div></div>';
                                                    }
                                                }
                                                ?>
                                                <div class="mb-3"><label>Add More Images (optional)</label><input type="file" name="images[]" class="form-control" accept="image/*" multiple></div>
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
                <div class="modal-header">
                    <h5 class="modal-title">Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Product Name *</label>
                                    <input type="text" name="name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Category *</label>
                                    <input type="text" name="category" class="form-control" placeholder="e.g., Electronics, Fashion" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label>Price (₹) *</label>
                                    <input type="number" step="0.01" name="price" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label>Stock Quantity *</label>
                                    <input type="number" name="stock" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label>Product Image</label>
                                    <input type="file" name="image" class="form-control" accept="image/*">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Add More Images (optional - Upload Multiple)</label>
                            <input type="file" name="images[]" class="form-control" accept="image/*" multiple>
                            <small class="text-muted">You can select multiple images at once</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Move product image up/down
        document.querySelectorAll('.move-image-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const imageId = this.getAttribute('data-image-id');
                const direction = this.getAttribute('data-direction');
                const fd = new FormData();
                fd.append('image_id', imageId);
                fd.append('direction', direction);
                
                fetch('../ajax/reorder_product_image.php', {
                    method: 'POST',
                    body: fd
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred');
                });
            });
        });

        // Delete product image
        document.querySelectorAll('.delete-image-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to delete this image?')) {
                    const imageId = this.getAttribute('data-image-id');
                    const productId = this.getAttribute('data-product-id');
                    const fd = new FormData();
                    fd.append('image_id', imageId);
                    
                    fetch('../ajax/delete_product_image.php', {
                        method: 'POST',
                        body: fd
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Image deleted successfully');
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred');
                    });
                }
            });
        });
    </script>
</body>
</html>
