<?php
include __DIR__ . '/config/db.php';  // Ensure correct path

if (!isset($conn)) {
    die("Database connection not established.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    />
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css"
        rel="stylesheet"
    />
    <link rel="stylesheet" href="styles.css" />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="#">Virtual Queuing System</a>
            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarNav"
            >
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link text-dark" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger fw-bold" href="logout.php"
                            >Logout</a
                        >
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="text-center mb-4 fw-bold text-primary">Choose Your Category</h2>

        <div
            id="categoryCarousel"
            class="carousel slide"
            data-bs-ride="carousel"
        >
            <div class="carousel-inner">
                <?php
                $result = $conn->query("SELECT * FROM categories");

                if (!$result) {
                    die("Error fetching categories: " . $conn->error);
                }

                $active = true;
                while ($row = $result->fetch_assoc()):
                ?>
                    <div class="carousel-item <?php if ($active) {
                        echo 'active';
                        $active = false;
                    } ?>">
                        <div class="d-flex justify-content-center">
                            <div
                                class="card category-card shadow-sm rounded-4 border-0"
                                style="width: 18rem;"
                            >
                                <img
                                    src="<?php echo htmlspecialchars($row['image']); ?>"
                                    class="card-img-top rounded-top"
                                    alt="<?php echo htmlspecialchars($row['name']); ?>"
                                />
                                <div class="card-body text-center">
                                    <h5 class="card-title fw-bold text-secondary">
                                        <?php echo htmlspecialchars($row['name']); ?>
                                    </h5>
                                    <!-- Changed link from categories.php to providers.php -->
                                    <a
                                        href="providers.php?category_id=<?php echo $row['id']; ?>"
                                        class="btn btn-primary rounded-pill px-4"
                                    >
                                        Explore <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <button
                class="carousel-control-prev"
                type="button"
                data-bs-target="#categoryCarousel"
                data-bs-slide="prev"
            >
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button
                class="carousel-control-next"
                type="button"
                data-bs-target="#categoryCarousel"
                data-bs-slide="next"
            >
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    </div>

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Poppins', sans-serif;
        }

        .category-card {
            transition: transform 0.3s ease-in-out;
            background: #ffffff;
        }

        .category-card:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .card-img-top {
            height: 220px;
            object-fit: cover;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ff7e5f, #feb47b);
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #ff6a5f, #fe944b);
        }

        .navbar {
            padding: 15px 0;
        }

        .navbar-brand {
            font-size: 22px;
        }

        .carousel {
            max-width: 600px;
            margin: auto;
        }

        .carousel-control-prev,
        .carousel-control-next {
            filter: invert(100%);
        }
    </style>
</body>
</html>
