<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireDeliveryLogin();

$has_availability = $conn->query("SHOW COLUMNS FROM delivery_partners LIKE 'is_available'");
if (!$has_availability || $has_availability->num_rows === 0) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_id = $_SESSION['delivery_id'];
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $stmt = $conn->prepare("UPDATE delivery_partners SET is_available = ? WHERE delivery_id = ?");
    $stmt->bind_param("ii", $is_available, $delivery_id);
    $stmt->execute();
}

header("Location: dashboard.php");
exit();
?>
