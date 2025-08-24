<?php
session_start();
include __DIR__ . '/config/db.php';

if (!isset($_GET['category_id'])) {
    echo "Category not specified.";
    exit;
}

$category_id = $_GET['category_id'];

// Get category name
$cat_stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
$cat_stmt->bind_param("i", $category_id);
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();
$category = $cat_result->fetch_assoc();

if (!$category) {
    echo "Category not found.";
    exit;
}

// Fetch subcategories under this category
$sub_stmt = $conn->prepare("SELECT * FROM subcategories WHERE category_id = ?");
$sub_stmt->bind_param("i", $category_id);
$sub_stmt->execute();
$sub_result = $sub_stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($category['name']); ?> - Providers</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .card-img-top {
            height: 200px;
            object-fit: cover;
        }
        .card:hover {
            transform: scale(1.03);
            transition: 0.3s;
        }
    </style>
</head>
<body>
<div class="container py-4">
    <h2 class="mb-4 text-center">Providers under "<?php echo htmlspecialchars($category['name']); ?>"</h2>
    <div class="row">
        <?php while ($sub = $sub_result->fetch_assoc()): 
            $subcat_id = $sub['id'];
            // Fetch providers under this subcategory
            $prov_stmt = $conn->prepare("SELECT * FROM providers WHERE subcategory_id = ?");
            $prov_stmt->bind_param("i", $subcat_id);
            $prov_stmt->execute();
            $prov_result = $prov_stmt->get_result();
            while ($provider = $prov_result->fetch_assoc()):
        ?>
        <div class="col-md-4 mb-4">
            <a href="services.php?provider_id=<?php echo $provider['id']; ?>" style="text-decoration: none; color: inherit;">
                <div class="card shadow-sm">
                    <img src="<?php echo htmlspecialchars($provider['image'] ?? 'default.jpg'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($provider['name']); ?>">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($provider['name']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($provider['address']); ?></p>
                    </div>
                </div>
            </a>
        </div>
        <?php endwhile; endwhile; ?>
    </div>
</div>
</body>
</html>

