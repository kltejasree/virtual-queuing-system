<?php
session_start();
$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);

// Fetch all queues for the logged-in user, including provider & service info
$query = $conn->prepare("
    SELECT q.id AS queue_id, q.status, q.joined_time,
           s.name AS service_name,
           p.name AS provider_name
    FROM queue q
    JOIN provider_services ps ON q.provider_service_id = ps.id
    JOIN services s ON ps.service_id = s.id
    JOIN providers p ON ps.provider_id = p.id
    WHERE q.user_id = ?
    ORDER BY q.joined_time DESC
");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

// Function to get queue position
function getPosition($conn, $provider_service_id, $queue_id) {
    $posQuery = $conn->prepare("
        SELECT COUNT(*) AS position 
        FROM queue 
        WHERE provider_service_id = ? AND status = 'waiting' AND id <= ?
    ");
    $posQuery->bind_param("ii", $provider_service_id, $queue_id);
    $posQuery->execute();
    $posResult = $posQuery->get_result();
    $pos = $posResult->fetch_assoc();
    return $pos ? $pos['position'] : '-';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Your Queue Status</title>
<style>
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f0f2f5;
    margin: 0; padding: 20px;
  }
  h1 {
    text-align: center;
    color: #333;
  }
  table {
    width: 90%;
    max-width: 800px;
    margin: 30px auto;
    border-collapse: collapse;
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  }
  th, td {
    padding: 15px 20px;
    text-align: left;
    border-bottom: 1px solid #ddd;
  }
  th {
    background-color: #007BFF;
    color: white;
  }
  tr:hover {
    background-color: #f1f9ff;
  }
  .status-waiting {
    color: #f0ad4e;
    font-weight: 600;
  }
  .status-notified {
    color: #28a745;
    font-weight: 700;
  }
  .status-served {
    color: #6c757d;
    font-weight: 600;
  }
  .no-queues {
    text-align: center;
    margin-top: 100px;
    font-size: 1.2rem;
    color: #666;
  }
  .back-link {
    display: block;
    text-align: center;
    margin-top: 30px;
    font-size: 1rem;
    color: #007BFF;
    text-decoration: none;
  }
  .back-link:hover {
    text-decoration: underline;
  }
</style>
</head>
<body>

<h1>Your Current Queues</h1>

<?php if ($result->num_rows > 0): ?>
<table>
  <thead>
    <tr>
      <th>Provider</th>
      <th>Service</th>
      <th>Joined Time</th>
      <th>Status</th>
      <th>Queue Position</th>
    </tr>
  </thead>
  <tbody>
    <?php while ($row = $result->fetch_assoc()):
      // Get queue position only if status is waiting
      $position = '-';
      if ($row['status'] === 'waiting') {
          // We need provider_service_id to get position; fetch it
          // Let's get it by querying queue for this queue_id
          $queueId = intval($row['queue_id']);
          $providerServiceQuery = $conn->prepare("SELECT provider_service_id FROM queue WHERE id = ?");
          $providerServiceQuery->bind_param("i", $queueId);
          $providerServiceQuery->execute();
          $psRes = $providerServiceQuery->get_result();
          $psRow = $psRes->fetch_assoc();
          $provider_service_id = intval($psRow['provider_service_id']);
          $position = getPosition($conn, $provider_service_id, $queueId);
      }
    ?>
    <tr>
      <td><?= htmlspecialchars($row['provider_name']) ?></td>
      <td><?= htmlspecialchars($row['service_name']) ?></td>
      <td><?= date("d M Y, H:i", strtotime($row['joined_time'])) ?></td>
      <td class="status-<?= htmlspecialchars($row['status']) ?>"><?= ucfirst($row['status']) ?></td>
      <td><?= $position ?></td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>
<?php else: ?>
  <p class="no-queues">You have no active queues.</p>
<?php endif; ?>

<a href="dashboard.php" class="back-link">Back to Dashboard</a>

</body>
</html>

<?php
$conn->close();
?>
