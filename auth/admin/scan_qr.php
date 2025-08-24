<?php
session_start();
header('Content-Type: application/json');

// ✅ Ensure admin session
if (!isset($_SESSION['admin_id']) || !$_SESSION['is_admin']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in again.']);
    exit;
}

$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

// ✅ Validate token input
$token = $_GET['token'] ?? '';
if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'Missing QR token.']);
    exit;
}

// ✅ Get token details from database
$stmt = $conn->prepare("SELECT queue_id, user_id, provider_service_id FROM qr_tokens WHERE token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired QR token.']);
    exit;
}

$data = $result->fetch_assoc();
$queue_id = $data['queue_id'];
$user_id = $data['user_id'];
$provider_service_id = $data['provider_service_id'];
$stmt->close();

// ✅ Check queue entry and status
$stmt = $conn->prepare("SELECT status FROM queue WHERE id = ? AND user_id = ? AND provider_service_id = ?");
$stmt->bind_param("iii", $queue_id, $user_id, $provider_service_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Queue entry not found for this QR token.']);
    exit;
}

$status = $result->fetch_assoc()['status'];
$stmt->close();

if ($status !== 'waiting') {
    echo json_encode(['success' => false, 'message' => "Already marked as '$status'."]);
    exit;
}

// ✅ Update queue status to 'served'
$update = $conn->prepare("UPDATE queue SET status = 'served', served_time = NOW() WHERE id = ?");
$update->bind_param("i", $queue_id);
$update->execute();
$update->close();

// ✅ Log scan (optional)
$admin_username = $_SESSION['admin_username'] ?? 'admin';
$ip_address = $_SERVER['REMOTE_ADDR'];
$log = $conn->prepare("INSERT INTO scan_logs (queue_id, user_id, provider_service_id, scanned_by, ip_address)
                       VALUES (?, ?, ?, ?, ?)");
$log->bind_param("iiiss", $queue_id, $user_id, $provider_service_id, $admin_username, $ip_address);
$log->execute();
$log->close();

echo json_encode(['success' => true, 'message' => '✅ User marked as served.']);
$conn->close();
?>

