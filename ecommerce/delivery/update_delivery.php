<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireDeliveryLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $task_id = intval($_POST['task_id']);
    $action = $_POST['action'];
    $delivery_id = $_SESSION['delivery_id'];
    
    $stmt = $conn->prepare("SELECT status FROM deliveries WHERE delivery_task_id = ? AND delivery_partner_id = ?");
    $stmt->bind_param("ii", $task_id, $delivery_id);
    $stmt->execute();
    $current = $stmt->get_result()->fetch_assoc();
    $current_status = $current['status'] ?? null;

    if ($current_status) {
        if ($action === 'reject' && $current_status === 'assigned') {
            $stmt = $conn->prepare("UPDATE deliveries SET status = 'pending', delivery_partner_id = NULL, assigned_at = NULL, accepted_at = NULL WHERE delivery_task_id = ? AND delivery_partner_id = ?");
            $stmt->bind_param("ii", $task_id, $delivery_id);
            $stmt->execute();
        } elseif ($action === 'accept' && $current_status === 'assigned') {
            $stmt = $conn->prepare("UPDATE deliveries SET status = 'accepted', accepted_at = NOW() WHERE delivery_task_id = ? AND delivery_partner_id = ?");
            $stmt->bind_param("ii", $task_id, $delivery_id);
            $stmt->execute();
        } elseif ($action === 'picked' && $current_status === 'accepted') {
            $stmt = $conn->prepare("UPDATE deliveries SET status = 'picked' WHERE delivery_task_id = ? AND delivery_partner_id = ?");
            $stmt->bind_param("ii", $task_id, $delivery_id);
            $stmt->execute();
        } elseif ($action === 'out_for_delivery' && $current_status === 'picked') {
            $stmt = $conn->prepare("UPDATE deliveries SET status = 'out_for_delivery' WHERE delivery_task_id = ? AND delivery_partner_id = ?");
            $stmt->bind_param("ii", $task_id, $delivery_id);
            $stmt->execute();
            $conn->query("UPDATE orders o JOIN deliveries d ON o.order_id = d.order_id SET o.status = 'shipped' WHERE d.delivery_task_id = $task_id");
        } elseif ($action === 'delivered' && $current_status === 'out_for_delivery') {
            $stmt = $conn->prepare("UPDATE deliveries SET status = 'delivered', delivered_at = NOW() WHERE delivery_task_id = ? AND delivery_partner_id = ?");
            $stmt->bind_param("ii", $task_id, $delivery_id);
            $stmt->execute();
            $conn->query("UPDATE orders o JOIN deliveries d ON o.order_id = d.order_id SET o.status = 'delivered' WHERE d.delivery_task_id = $task_id");
        }
    }
}

header("Location: dashboard.php");
exit();
?>
