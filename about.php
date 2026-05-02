<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Rwanda MediFinder</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .hero {
            background-color: #007bff;
            color: white;
            padding: 80px 0;
            text-align: center;
        }
        .section {
            padding: 50px 0;
        }
        .section h2 {
            margin-bottom: 30px;
        }
        .card {
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="index.php">Rwanda MediFinder</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link active" href="#">About Us</a></li>
                <li class="nav-item"><a class="nav-link" href="pharmacy_login.php">Pharmacy Login</a></li>
                <li class="nav-item"><a class="nav-link" href="admin_login.php">Admin Login</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<div class="hero">
    <h1>About Rwanda MediFinder</h1>
    <p class="lead">Connecting patients and pharmacies efficiently across Rwanda</p>
</div>

<!-- Our Mission & Vision -->
<div class="container section">
    <div class="row">
        <div class="col-md-6">
            <h2>Our Mission</h2>
            <p>To simplify access to medicines and healthcare services, improve patient-pharmacy communication, and support efficient pharmacy management.</p>
        </div>
        <div class="col-md-6">
            <h2>Our Vision</h2>
            <p>To be Rwanda’s leading digital solution for connecting patients with pharmacies, promoting accessible healthcare for all.</p>
        </div>
    </div>
</div>

<!-- What We Offer -->
<div class="container section">
    <h2 class="text-center">What We Offer</h2>
    <div class="row text-center mt-4">
        <div class="col-md-4 mb-3">
            <div class="card p-4">
                <h4>For Patients</h4>
                <p>Search medicines, upload prescriptions, make reservations, and receive notifications when pharmacies respond.</p>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card p-4">
                <h4>For Pharmacies</h4>
                <p>Manage inventory, track reservations, and communicate directly with patients through a secure dashboard.</p>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card p-4">
                <h4>Reliable Service</h4>
                <p>Experience smooth, transparent, and user-friendly interactions between patients and pharmacies across Rwanda.</p>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-white text-center py-4">
    <p>&copy; <?= date('Y') ?> Rwanda MediFinder. All rights reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
