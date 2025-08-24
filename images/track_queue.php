<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_id = $_SESSION['user_id'];

// Get latest queue entry
$stmt = $conn->prepare("SELECT id, provider_service_id, joined_time, status FROM queue WHERE user_id = ? ORDER BY joined_time DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "You have not joined any queue.";
    exit();
}

$queue = $result->fetch_assoc();
$queue_id = $queue['id'];
$provider_service_id = $queue['provider_service_id'];
$joined_time = $queue['joined_time'];
$status = $queue['status'];

$stmt->close();

// Get position in queue
$stmt = $conn->prepare("SELECT COUNT(*) AS position FROM queue WHERE provider_service_id = ? AND joined_time <= ? AND status = 'waiting'");
$stmt->bind_param("is", $provider_service_id, $joined_time);
$stmt->execute();
$position = $stmt->get_result()->fetch_assoc()['position'];
$stmt->close();

$estimated_wait = ($position - 1) * 5; // 5 minutes per person

?>
<!DOCTYPE html>
<html>
<head>
    <title>Track My Queue</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f4f4f4; }
        .card {
            background: white;
            padding: 20px;
            max-width: 400px;
            margin: auto;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .label { font-weight: bold; margin-top: 10px; }
    </style>
    <script>
        setInterval(() => location.reload(), 10000); // refresh every 10s
    </script>
</head>
<body>
    <div class="card">
        <h2>📍 Queue Status</h2>
        <p><span class="label">Queue ID:</span> <?= $queue_id ?></p>
        <p><span class="label">Status:</span> <?= ucfirst($status) ?></p>
        <p><span class="label">Your Position:</span> <?= $position ?></p>
        <p><span class="label">Estimated Wait:</span> <?= $estimated_wait ?> mins</p>

        <br><a href="user_dashboard.php">← Back to Dashboard</a>
    </div>
</body>
</html>
