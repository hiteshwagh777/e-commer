<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to vote']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$user_id = $_SESSION['user_id'];
$review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;
$vote_type = isset($_POST['vote_type']) ? $_POST['vote_type'] : '';

if ($review_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid review']);
    exit();
}

if (!in_array($vote_type, ['helpful', 'not_helpful'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid vote type']);
    exit();
}

// Check if user already voted
$check = $conn->prepare("SELECT vote_type FROM review_votes WHERE user_id = ? AND review_id = ?");
$check->bind_param("ii", $user_id, $review_id);
$check->execute();
$existing = $check->get_result()->fetch_assoc();

if ($existing) {
    if ($existing['vote_type'] === $vote_type) {
        // Remove vote if clicking same button
        $delete = $conn->prepare("DELETE FROM review_votes WHERE user_id = ? AND review_id = ?");
        $delete->bind_param("ii", $user_id, $review_id);
        $delete->execute();
        $action = 'removed';
    } else {
        // Update vote if changing
        $update = $conn->prepare("UPDATE review_votes SET vote_type = ? WHERE user_id = ? AND review_id = ?");
        $update->bind_param("sii", $vote_type, $user_id, $review_id);
        $update->execute();
        $action = 'updated';
    }
} else {
    // Insert new vote
    $insert = $conn->prepare("INSERT INTO review_votes (user_id, review_id, vote_type) VALUES (?, ?, ?)");
    $insert->bind_param("iis", $user_id, $review_id, $vote_type);
    $insert->execute();
    $action = 'added';
}

// Get updated counts
$counts = $conn->prepare("
    SELECT 
        SUM(CASE WHEN vote_type = 'helpful' THEN 1 ELSE 0 END) as helpful_count,
        SUM(CASE WHEN vote_type = 'not_helpful' THEN 1 ELSE 0 END) as not_helpful_count
    FROM review_votes 
    WHERE review_id = ?
");
$counts->bind_param("i", $review_id);
$counts->execute();
$result = $counts->get_result()->fetch_assoc();

echo json_encode([
    'success' => true,
    'action' => $action,
    'helpful_count' => $result['helpful_count'] ?? 0,
    'not_helpful_count' => $result['not_helpful_count'] ?? 0
]);
?>
