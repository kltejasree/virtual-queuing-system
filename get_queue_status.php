<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed"]);
    exit();
}

$queue_id = $_POST['queue_id'] ?? 0;
$provider_service_id = $_POST['provider_service_id'] ?? 0;

$avg_service_time = 5; // minutes per user

// Get status and joined_time
$query = "SELECT status, joined_time FROM queue WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $queue_id);
$stmt->execute();
$result = $stmt->get_result();
if (!$result->num_rows) {
    echo json_encode(["error" => "Queue entry not found"]);
    exit();
}
$row = $result->fetch_assoc();
$status = $row['status'];
$joined_time = $row['joined_time'];

// Calculate current position in queue
$pos_query = "SELECT COUNT(*) AS position FROM queue 
              WHERE provider_service_id = ? 
              AND status = 'waiting' 
              AND joined_time <= ?";
$stmt2 = $conn->prepare($pos_query);
$stmt2->bind_param("is", $provider_service_id, $joined_time);
$stmt2->execute();
$pos_result = $stmt2->get_result();
$pos_data = $pos_result->fetch_assoc();
$position = (int)$pos_data['position'];

echo json_encode([
    "status" => $status,
    "position" => $status === 'waiting' ? $position : "-",
    "estimated_wait" => $status === 'waiting' ? (($position - 1) * $avg_service_time) : "-"
]);
?>

<?php
/*
session_start();
header('Content-Type: application/json');

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authorized']);
    exit();
}

// Check if required POST data is present
if (!isset($_POST['queue_id']) || !isset($_POST['provider_service_id'])) {
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$queue_id = intval($_POST['queue_id']);
$provider_service_id = intval($_POST['provider_service_id']);
$user_id = $_SESSION['user_id'];

$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

// Get the queue status and joined_time for the specific queue ID
$stmt = $conn->prepare("SELECT joined_time, status FROM queue WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $queue_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Queue not found']);
    exit();
}

$row = $result->fetch_assoc();
$joined_time = $row['joined_time'];
$status = $row['status'];

// Calculate position in queue (if still waiting)
if ($status === 'waiting') {
    $position_stmt = $conn->prepare("
        SELECT COUNT(*) AS position FROM queue 
        WHERE provider_service_id = ? 
          AND status = 'waiting' 
          AND joined_time <= ?
    ");
    $position_stmt->bind_param("is", $provider_service_id, $joined_time);
    $position_stmt->execute();
    $position_result = $position_stmt->get_result();
    $position_data = $position_result->fetch_assoc();
    $position = intval($position_data['position']);

    $avg_service_time = 5; // avg service time per person in minutes
    $estimated_wait = max(0, ($position - 1) * $avg_service_time);

    echo json_encode([
        'status' => $status,
        'position' => $position,
        'estimated_wait' => $estimated_wait
    ]);
} else {
    // If served or left, return status only
    echo json_encode([
        'status' => $status,
        'position' => '-',
        'estimated_wait' => '-'
    ]);
}

$conn->close();
?>
*/

