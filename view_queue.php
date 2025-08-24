<?php
$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Get provider_service_id from GET
$provider_service_id = intval($_GET['provider_service_id'] ?? 0);
if (!$provider_service_id) die("Invalid service selected.");

// Set average service time per user (in minutes)
$avg_service_time = 5;

// Fetch service and provider names
$serviceRes = $conn->query("
    SELECT s.name AS service_name, p.name AS provider_name, ps.provider_id
    FROM provider_services ps
    JOIN services s ON ps.service_id = s.id
    JOIN providers p ON ps.provider_id = p.id
    WHERE ps.id = $provider_service_id
");

$serviceInfo = $serviceRes->fetch_assoc();
if (!$serviceInfo) die("Service not found.");
$provider_id = $serviceInfo['provider_id'];

// Fetch queue entries for this service
$sql = "
    SELECT q.id, u.name, q.joined_time, q.status
    FROM queue q
    LEFT JOIN user u ON q.user_id = u.id
    WHERE q.provider_service_id = $provider_service_id
    ORDER BY q.joined_time ASC
";

$result = $conn->query($sql);

$queue_count = $result ? $result->num_rows : 0;
$overall_expected_time = $queue_count * $avg_service_time; // total wait time in minutes
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="refresh" content="30">

  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Current Queue - <?= htmlspecialchars($serviceInfo['service_name']) ?></title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f9fafb;
      margin: 0; padding: 20px;
      max-width: 700px;
      margin-left: auto;
      margin-right: auto;
    }
    h1 {
      text-align: center;
      color: #222;
      margin-bottom: 10px;
    }
    h2 {
      text-align: center;
      color: #555;
      margin-top: 0;
      margin-bottom: 10px;
      font-weight: normal;
    }
    h3 {
      text-align: center;
      color: #007BFF;
      margin-top: 5px;
      margin-bottom: 30px;
      font-weight: normal;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      box-shadow: 0 3px 15px rgba(0,0,0,0.1);
      background: white;
      border-radius: 10px;
      overflow: hidden;
    }
    th, td {
      padding: 12px 15px;
      text-align: left;
      border-bottom: 1px solid #eee;
    }
    th {
      background-color: #007BFF;
      color: white;
      font-weight: 600;
    }
    tr:last-child td {
      border-bottom: none;
    }
    .no-queue {
      text-align: center;
      margin-top: 40px;
      font-size: 1.1rem;
      color: #555;
    }
    .back-link {
      display: block;
      margin-top: 30px;
      text-align: center;
      font-size: 1rem;
      color: #007BFF;
      text-decoration: none;
    }
    .back-link:hover {
      text-decoration: underline;
    }
    .status-label {
      font-weight: bold;
      padding: 4px 8px;
      border-radius: 4px;
      display: inline-block;
    }
    .waiting { background-color: #ffeb3b; color: #000; }
    .notified { background-color: #2196f3; color: #fff; }
    .served { background-color: #4caf50; color: #fff; }
  </style>
</head>
<body>
  <h1>Current Queue for</h1>
  <h2><?= htmlspecialchars($serviceInfo['provider_name']) ?> &raquo; <?= htmlspecialchars($serviceInfo['service_name']) ?></h2>
  <h3>Total users waiting: <?= $queue_count ?> | Overall expected wait time: <?= $overall_expected_time ?> minutes</h3>

  <?php if ($result && $queue_count > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Position</th>
          <th>User</th>
          <th>Joined Time</th>
          <th>Expected Wait Time</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php 
        $position = 1;
        while ($row = $result->fetch_assoc()):
          $expected_wait = ($position - 1) * $avg_service_time;
          $status = htmlspecialchars($row['status']);
        ?>
          <tr>
            <td><?= $position ?></td>
            <td><?= htmlspecialchars($row['name'] ?? 'Guest') ?></td>
            <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($row['joined_time']))) ?></td>
            <td><?= $expected_wait ?> minutes</td>
            <td><span class="status-label <?= $status ?>"><?= ucfirst($status) ?></span></td>
          </tr>
        <?php 
          $position++;
        endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <div class="no-queue">No users are currently in the queue.</div>
  <?php endif; ?>

  <a href="services.php?provider_id=<?= intval($provider_id) ?>" class="back-link">&larr; Back to Services</a>

</body>
</html>

<?php $conn->close(); ?>








