<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdminLogin();

$message = '';
$has_table = $conn->query("SHOW TABLES LIKE 'site_settings'")->num_rows > 0;
if (!$has_table) {
    $message = '<div class="alert alert-warning">Run <code>database_admin_addon.sql</code> to enable About Us & Contact management.</div>';
} else {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        foreach (['about_us', 'contact_email', 'contact_phone', 'contact_address', 'contact_hours'] as $key) {
            $val = isset($_POST[$key]) ? $conn->real_escape_string($_POST[$key]) : '';
            $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('$key', '$val') ON DUPLICATE KEY UPDATE setting_value = '$val'");
        }
        $message = '<div class="alert alert-success">Content saved.</div>';
    }
    $settings = [];
    if ($has_table) {
        $r = $conn->query("SELECT setting_key, setting_value FROM site_settings");
        while ($row = $r->fetch_assoc()) $settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About & Contact - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>
    <div class="container-fluid my-4">
        <h2><i class="fas fa-info-circle"></i> About Us & Contact Details</h2>
        <?php echo $message; ?>
        <?php if ($has_table): ?>
        <div class="card mt-4">
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label>About Us (shown on footer/about page)</label>
                        <textarea name="about_us" class="form-control" rows="4"><?php echo htmlspecialchars($settings['about_us'] ?? ''); ?></textarea>
                    </div>
                    <hr>
                    <h5>Contact Information</h5>
                    <div class="row">
                        <div class="col-md-6"><div class="mb-3"><label>Email</label><input type="email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>"></div></div>
                        <div class="col-md-6"><div class="mb-3"><label>Phone</label><input type="text" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>"></div></div>
                    </div>
                    <div class="mb-3"><label>Address</label><textarea name="contact_address" class="form-control" rows="2"><?php echo htmlspecialchars($settings['contact_address'] ?? ''); ?></textarea></div>
                    <div class="mb-3"><label>Business Hours</label><input type="text" name="contact_hours" class="form-control" value="<?php echo htmlspecialchars($settings['contact_hours'] ?? ''); ?>" placeholder="e.g. Mon-Sat: 9 AM - 6 PM"></div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
