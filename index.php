<?php
// patient_search.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rwanda MediFinder Home</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body, html {
            height: 100%;
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background: #f8f9fa;
        }

        /* Sticky footer */
        .wrapper {
            min-height: 100%;
            display: flex;
            flex-direction: column;
        }
        .content {
            flex: 1;
        }

        /* Welcome heading */
        .welcome-heading {
            font-weight: 800;
            font-size: 3rem;
            text-align: center;
            margin-top: 60px;
        }
        .welcome-heading span.medi { color: #0d6efd; }
        .welcome-heading span.finder { color: #28a745; }

        .lead-text {
            text-align: center;
            font-size: 1.2rem;
            margin-bottom: 40px;
        }

        /* Search card */
        .search-card {
            max-width: 600px;
            margin: 0 auto 50px auto;
            padding: 30px;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .search-card input.form-control {
            border-radius: 50px 0 0 50px;
        }

        .search-card label.input-group-text {
            border-radius: 0 50px 50px 0;
            background: #0d6efd;
            color: #fff;
            cursor: pointer;
        }

        /* Footer */
        footer {
            background: #0d6efd;
            color: #fff;
            padding: 20px 0;
        }
        footer a {
            color: #fff;
            text-decoration: none;
            margin: 0 10px;
            font-weight: 500;
        }
        footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body style="
    background-image: url('t.jpg');
    background-size: cover;       
    background-repeat: no-repeat;  
    background-position: center;  
">


<div class="wrapper">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">Rwanda MediFinder</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Patient</a></li>
                    <li class="nav-item"><a class="nav-link" href="pharmacy_login.php">Pharmacy Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_login.php">Admin Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="notifications.php">Notifications</a></li>
                </ul>
            </div>
        </div>
    </nav>
<br><br>
    <div class="content">
        <!-- Welcome Section -->
        <h1 class="welcome-heading">
            <span class="medi">Medi</span><span class="finder">Finder</span> Rwanda
        </h1>
        <p class="lead-text">Find your medicine or upload your prescription to locate the nearest pharmacy.</p>
<br><br>
        <!-- Search Card -->
        <div class="search-card">
            <form action="search_result.php" method="POST" enctype="multipart/form-data">
                <div class="input-group mb-3">
                    <input type="text" name="medicine_name" class="form-control" placeholder="Search by medicine name or ordonnance">
                    <label class="input-group-text" for="prescription_photo">
                        <i class="fas fa-file-upload"></i>
                    </label>
                    <input type="file" name="prescription_photo" id="prescription_photo" accept="image/*,application/pdf" style="display:none;">
                </div>

                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">

                <button type="submit" class="btn btn-primary w-100" style="border-radius: 50px; font-weight:600;">
                    Find Nearest Pharmacy
                </button>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer class="mt-auto">
        <div class="container text-center">
            <div class="mb-2">
                <a href="about.php">About MediFinder</a>
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="#">Contact Support</a>
            </div>
            <p style="margin:0; font-size: 14px; opacity: 0.9;">&copy; <?php echo date("Y"); ?> MediFinder. All rights reserved.</p>
        </div>
    </footer>
</div>

<!-- Geolocation Script -->
<script>
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            document.getElementById('latitude').value = position.coords.latitude;
            document.getElementById('longitude').value = position.coords.longitude;
        }, function(error) {
            console.log("Geolocation not allowed or failed: " + error.message);
        });
    } else {
        console.log("Geolocation is not supported by this browser.");
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
