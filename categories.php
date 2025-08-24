<?php
$conn = new mysqli("localhost", "root", "", "virtual_queue");

if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$sql = "SELECT * FROM categories";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Categories</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f4f6f8;
      margin: 0; padding: 20px;
    }
    h1 {
      text-align: center;
      color: #333;
      margin-bottom: 30px;
      font-weight: 700;
    }
    .container {
      max-width: 960px;
      margin: auto;
      display: grid;
      grid-template-columns: repeat(auto-fit,minmax(220px,1fr));
      gap: 20px;
    }
    .card {
      background: white;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      padding: 20px;
      text-align: center;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      cursor: pointer;
      text-decoration: none;
      color: inherit;
    }
    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.15);
    }
    .card img {
      max-width: 100px;
      margin-bottom: 15px;
      border-radius: 8px;
      object-fit: cover;
    }
    .card h2 {
      font-size: 1.25rem;
      margin: 0;
      color: #007BFF;
    }
  </style>
</head>
<body>
  <h1>Service Categories</h1>
  <div class="container">
    <?php while ($row = $result->fetch_assoc()): ?>
      <a href="providers.php?category_id=<?= $row['id'] ?>" class="card">
        <img src="<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" />
        <h2><?= htmlspecialchars($row['name']) ?></h2>
      </a>
    <?php endwhile; ?>
  </div>
</body>
</html>

<?php $conn->close(); ?>
