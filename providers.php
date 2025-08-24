<?php
$conn = new mysqli("localhost", "root", "", "virtual_queue");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$category_id = intval($_GET['category_id'] ?? 0);
if (!$category_id) die("Invalid category");

$catRes = $conn->query("SELECT name FROM categories WHERE id = $category_id");
$category = $catRes->fetch_assoc();

$sql = "SELECT * FROM providers WHERE category_id = $category_id";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Providers - <?= htmlspecialchars($category['name']) ?></title>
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
      cursor: pointer;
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
  <h1>Providers in <?= htmlspecialchars($category['name']) ?></h1>
  <div class="container">
    <?php while ($row = $result->fetch_assoc()): ?>
      <a href="services.php?provider_id=<?= $row['id'] ?>&category_id=<?= $category_id ?>" class="card">
        <img src="<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" />
        <h2><?= htmlspecialchars($row['name']) ?></h2>
        <div class="details">
          <?= nl2br(htmlspecialchars($row['address'])) ?><br>
          Phone: <?= htmlspecialchars($row['phone']) ?>
        </div>
      </a>
    <?php endwhile; ?>
  </div>
  <a href="categories.php" class="back-link">&larr; Back to Categories</a>
</body>
</html>

<?php $conn->close(); ?>

