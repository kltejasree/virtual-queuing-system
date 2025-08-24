<?php
include __DIR__ . '/config/db.php';

$queue_id = intval($_GET['queue_id'] ?? 0);

if (!$queue_id) {
    die("Invalid queue ID");
}

// Mark as checked-in
$stmt = $conn->prepare("UPDATE queue SET checked_in = 1, status = 'active' WHERE id = ?");
$stmt->bind_param("i", $queue_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "✅ Check-in successful for Queue ID: $queue_id";
} else {
    echo "⚠️ Already checked in or invalid queue.";
}

$stmt->close();
$conn->close();
?>
