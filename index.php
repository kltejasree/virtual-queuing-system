<?php
session_start();
$loggedIn = isset($_SESSION['user_id']); // change 'user_id' to your session login variable
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Virtual Queuing System</title>

    <!-- Bootstrap CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        /* Custom Styles */
        body {
           
            background: url("images/update_the_passenger.png") no-repeat center center;
            background-size: cover;
            background-color: rgba(255, 255, 255, 0.7); /* 50% white overlay */
            background-blend-mode: lighten; /* or multiply/overlay depending on effect */


        }
        .navbar {
            background-color: #007bff;
        }
        .navbar-brand,
        .nav-link {
            color: white !important;
        }
        .hero {
            text-align: center;
            padding: 100px 20px;
            background: url('assets/images/queue-bg.jpg') no-repeat center center/cover;
            color: black;
        }
        .hero h1 {
            font-size: 3em;
        }
        .hero p {
            font-size: 1.2em;
        }
        .categories {
            padding: 40px 0;
            text-align: center;
        }
        .category-card {
            box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            transition: transform 0.3s ease;
        }
        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 8px 20px rgba(0, 123, 255, 0.3);
        }
        .category-card img {
            width: 100%;
            height: 200px;
            border-radius: 10px 10px 0 0;
            object-fit: cover;
        }
        .how-it-works {
            background: #007bff;
            color: white;
            padding: 50px 20px;
            text-align: center;
        }
        .footer {
            text-align: center;
            background: #333;
            color: white;
            padding: 15px;
        }
        .btn-primary {
            background-color: #0069d9;
            border-color: #0062cc;
        }
        .btn-primary:hover {
            background-color: #0053ba;
            border-color: #004aaf;
        }
        .explore{
            padding: 10px 10px 10px 10px;
            margin-bottom:20px;
            text-align: center;
        
        }
    </style>
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="#">VQueue</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" >
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="service.php">Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                    <li class="nav-item"><a class="nav-link" href="auth/login.php">Login</a></li>
                    <?php if ($loggedIn): ?>
                        <li class="nav-item"><a class="btn btn-light ms-2" href="auth/logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="btn btn-light ms-2" href="auth/logout.php">Logout</a></li>
                    <?php endif; ?>
                    
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Skip the Line, Save Time!</h1>
            <p>Join virtual queues for banks, hospitals, restaurants, and more.</p>
            <?php if (!$loggedIn): ?>
                <a href="auth/register.php" class="btn btn-light btn-lg">Get Started</a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories">
        <div class="container">
            <h2 class="mb-4">Select Your Service</h2>
            <div class="row">
                <!-- Banks -->
                <div class="col-md-4 mb-4">
                    <div class="card category-card">
                        <img src="images/bank.jpg" alt="Banks" style="height:300px;width:100%;"/>
                        <div class="card-body text-center">
                            <h5 class="card-title">Banks</h5>
                            <?php if ($loggedIn): ?>
                                <a href="providers.php?category_id=1" class="btn btn-primary">Explore</a>
                            <?php else: ?>
                                <a href="auth/login.php" class="btn btn-primary">Login to Explore</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <!-- Hospitals -->
                <div class="col-md-4 mb-4">
                    <div class="card category-card">
                        <img src="images/hospital.jpg" alt="Hospitals" style="height:300px;width:100%;"/>
                        <div class="card-body text-center">
                            <h5 class="card-title">Hospitals</h5>
                            <?php if ($loggedIn): ?>
                                <a href="providers.php?category_id=2" class="btn btn-primary">Explore</a>
                            <?php else: ?>
                                <a href="auth/login.php" class="btn btn-primary">Login to Explore</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <!-- Restaurants -->
                <div class="col-md-4 mb-4">
                    <div class="card category-card">
                        <img src="images/restaurant.jpg" alt="Restaurants" style="height:300px;width:100%;"/>
                        <div class="card-body text-center">
                            <h5 class="card-title">Restaurants</h5>
                            <?php if ($loggedIn): ?>
                                <a href="providers.php?category_id=3" class="btn btn-primary">Explore</a>
                            <?php else: ?>
                                <a href="auth/login.php" class="btn btn-primary">Login to Explore</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="explore">
        <h2>Explore More Services</h2>
        <button onclick = document.location.href="categories.php" style="padding:10px;background-color:#0069d9; color:white;border:1px black solid;border-radius:10px">Explore</button>
    </section>
    <!-- How It Works Section -->
    <section class="how-it-works">
        <div class="container">
            <h2>How It Works</h2>
            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="card p-3 text-center">
                        <h5>1. Choose a Category</h5>
                        <p>Select banks, hospitals, or restaurants.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-3 text-center">
                        <h5>2. Select a Service</h5>
                        <p>Pick the service you need.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-3 text-center">
                        <h5>3. Join the Queue</h5>
                        <p>Enter the virtual queue and get updates.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Virtual Queuing System. All rights reserved.</p>
    </footer>

</body>
</html>
