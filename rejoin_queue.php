<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "User not logged in"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
$queue_id = $data['queue_id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Get the expired/left queue record
$query = "SELECT * FROM queue WHERE id = ? AND user_id = ? AND (status = 'expired' OR status = 'left')";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $queue_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result->num_rows) {
    echo json_encode(["success" => false, "message" => "Invalid or already rejoined queue"]);
    exit();
}

$old = $result->fetch_assoc();
$provider_service_id = $old['provider_service_id'];

// Insert new queue entry
$insert = $conn->prepare("INSERT INTO queue (user_id, provider_service_id, joined_time, status) VALUES (?, ?, NOW(), 'waiting')");
$insert->bind_param("ii", $user_id, $provider_service_id);

if ($insert->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "Could not rejoin queue"]);
}
?>

<?php
/*
session_start();
include __DIR__ . '/config/db.php';


header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$queue_id = intval($data['queue_id']);
$user_id = $_SESSION['user_id'];

// Step 1: Check if the queue belongs to user and is expired/left
$sql = "SELECT * FROM queue WHERE id = ? AND user_id = ? AND status IN ('expired', 'left')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $queue_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(["success" => false, "message" => "Invalid queue or already active."]);
    exit;
}

// Step 2: Insert new active queue for same service
$row = $result->fetch_assoc();
$provider_service_id = $row['provider_service_id'];

$insert = $conn->prepare("INSERT INTO queue (user_id, provider_service_id, status, joined_time) VALUES (?, ?, 'active', NOW())");
$insert->bind_param("ii", $user_id, $provider_service_id);

if ($insert->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "Could not rejoin queue."]);
}
?>
*/
