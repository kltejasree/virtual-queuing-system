<?php
$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$provider_id = intval($_GET['provider_id'] ?? 0);
if (!$provider_id) die("Invalid provider");

$provRes = $conn->query("SELECT name FROM providers WHERE id = $provider_id");
$provider = $provRes->fetch_assoc();

// Modified query to also select provider_services.id as provider_service_id
$sql = "SELECT s.*, ps.id AS provider_service_id FROM services s 
        INNER JOIN provider_services ps ON s.id = ps.service_id 
        WHERE ps.provider_id = $provider_id";
$result = $conn->query($sql);

$category_id = intval($_GET['category_id'] ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Services - <?= htmlspecialchars($provider['name']) ?></title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f9fafb;
      margin: 0; padding: 20px;
    }
    h1 {
      text-align: center;
      color: #222;
      margin-bottom: 30px;
      font-weight: 700;
    }
    .container {
      max-width: 960px;
      margin: auto;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 20px;
    }
    .card {
      background: white;
      border-radius: 12px;
      box-shadow: 0 3px 15px rgba(0,0,0,0.08);
      padding: 20px;
      transition: box-shadow 0.3s ease;
      text-decoration: none;
      color: #222;
      display: flex;
      flex-direction: column;
      align-items: center;
      cursor: default;
    }
    .card:hover {
      box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }
    .card img {
      max-width: 250px;
      height: 250px;
      object-fit: cover;
      border-radius: 10px;
      margin-bottom: 15px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .card h2 {
      margin: 0 0 10px;
      font-size: 1.2rem;
      color: #007BFF;
      text-align: center;
    }
    .details {
      font-size: 0.9rem;
      color: #555;
      text-align: center;
      margin-bottom: 15px;
    }
    .button-group {
      display: flex;
      gap: 10px;
      justify-content: center;
      width: 100%;
    }
    .join-btn, .view-queue-btn {
      flex: 1;
      text-align: center;
      padding: 10px 15px;
      border-radius: 6px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      font-size: 0.95rem;
      user-select: none;
      transition: background-color 0.3s ease;
      color: white;
      border: none;
      display: inline-block;
    }
    .join-btn {
      background-color: #28a745;
    }
    .join-btn:hover {
      background-color: #218838;
    }
    .view-queue-btn {
      background-color: #007BFF;
    }
    .view-queue-btn:hover {
      background-color: #0056b3;
    }
    .back-link {
      display: block;
      max-width: 960px;
      margin: 30px auto 0;
      font-size: 1rem;
      color: #007BFF;
      text-decoration: none;
      text-align: center;
    }
    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <h1>Services offered by <?= htmlspecialchars($provider['name']) ?></h1>
  <div class="container">
    <?php while ($row = $result->fetch_assoc()): ?>
      <div class="card">
        <img src="<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" />
        <h2><?= htmlspecialchars($row['name']) ?></h2>
        <div class="details">
          <?= nl2br(htmlspecialchars($row['description'])) ?>
        </div>
        <div class="button-group">
           <a href="join_queue_action.php?provider_service_id=<?= intval($row['provider_service_id']) ?>" class="join-btn">Join Queue</a>
          <a href="view_queue.php?provider_service_id=<?= intval($row['provider_service_id']) ?>" class="view-queue-btn">View Current Queue</a>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
  <a href="providers.php?category_id=<?= $category_id ?>" class="back-link">&larr; Back to Providers</a>
</body>
</html>

<?php $conn->close(); ?>
