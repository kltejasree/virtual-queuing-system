<?php
session_start();
$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Check user login
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if not logged in
    header("Location: login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);
$provider_service_id = intval($_GET['provider_service_id'] ?? 0);
if (!$provider_service_id) die("Invalid service.");

// Check if the service exists
$check = $conn->prepare("SELECT s.name, p.name AS provider_name FROM services s 
                        JOIN provider_services ps ON s.id = ps.service_id
                        JOIN providers p ON ps.provider_id = p.id
                        WHERE ps.id = ?");
$check->bind_param("i", $provider_service_id);
$check->execute();
$result = $check->get_result();
if ($result->num_rows === 0) {
    die("Service not found.");
}
$service_info = $result->fetch_assoc();

// Optional: Check if user is already in queue for the same service and still waiting
$checkQueue = $conn->prepare("SELECT id FROM queue WHERE user_id = ? AND provider_service_id = ? AND status = 'waiting'");
$checkQueue->bind_param("ii", $user_id, $provider_service_id);
$checkQueue->execute();
$queueRes = $checkQueue->get_result();
if ($queueRes->num_rows > 0) {
    die("You are already in the queue for this service.");
}

// Insert user into queue
$insert = $conn->prepare("INSERT INTO queue (user_id, provider_service_id, joined_time, status) VALUES (?, ?, NOW(), 'waiting')");
$insert->bind_param("ii", $user_id, $provider_service_id);
if ($insert->execute()) {
    $queue_id = $conn->insert_id;

    // Calculate current position in the queue
    $posQuery = $conn->prepare("SELECT COUNT(*) AS position FROM queue WHERE provider_service_id = ? AND status = 'waiting' AND id <= ?");
    $posQuery->bind_param("ii", $provider_service_id, $queue_id);
    $posQuery->execute();
    $posResult = $posQuery->get_result();
    $position = $posResult->fetch_assoc()['position'];

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8" />
      <meta name="viewport" content="width=device-width, initial-scale=1" />
      <title>Queue Confirmation</title>
      <style>
        body {
          font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
          background: #f9fafb;
          margin: 0; padding: 20px;
          text-align: center;
        }
        .box {
          background: white;
          max-width: 480px;
          margin: 100px auto;
          padding: 30px;
          border-radius: 12px;
          box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        h1 {
          color: #28a745;
          margin-bottom: 20px;
        }
        p {
          font-size: 1.1rem;
          color: #333;
          margin-bottom: 10px;
        }
        a {
          display: inline-block;
          margin-top: 25px;
          padding: 10px 20px;
          background-color: #007BFF;
          color: white;
          text-decoration: none;
          border-radius: 6px;
          font-weight: 600;
          transition: background-color 0.3s ease;
        }
        a:hover {
          background-color: #0056b3;
        }
      </style>
    </head>
    <body>
      <div class="box">
        <h1>Successfully Joined the Queue!</h1>
        <p>Provider: <strong><?= htmlspecialchars($service_info['provider_name']) ?></strong></p>
        <p>Service: <strong><?= htmlspecialchars($service_info['name']) ?></strong></p>
        <p>Your queue position is: <strong><?= intval($position) ?></strong></p>
        <a href="my_queue.php">View Your Queue Status</a>
      </div>
    </body>
    </html>
    <?php
} else {
    die("Failed to join queue. Please try again.");
}

$conn->close();
?>
