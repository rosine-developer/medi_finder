<?php
// patient_search.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Search - Rwanda MediFinder</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css"> <!-- External CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">Rwanda MediFinder</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="#">Patient</a></li>
                    <li class="nav-item"><a class="nav-link" href="pharmacy_login.php">Pharmacy Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_login.php">Admin Login</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Add top padding to prevent navbar overlap -->
    <div style="padding-top: 80px;"></div>

    <!-- Search Section -->
    <div class="container">
        <div class="welcome-section">
            <h1>Search Medicine / Upload Prescription</h1>
            <p class="lead">Type the medicine name or upload your ordonnance photo, and find the nearest pharmacy.</p>

            <div class="action-card mx-auto">
                <form action="search_result.php" method="POST" enctype="multipart/form-data">
                    <!-- Input Group -->
                    <div class="input-group mb-3">
                        <!-- Medicine name input -->
                        <input type="text" name="medicine_name" class="form-control" placeholder="Search by name / ordonnance photo">

                        <!-- Upload icon inside input -->
                        <label class="input-group-text" for="prescription_photo" style="cursor:pointer;">
                            <i class="fas fa-file-upload"></i>
                        </label>
                        <input type="file" name="prescription_photo" id="prescription_photo" accept="image/*,application/pdf" style="display:none;">
                    </div>

                    <!-- Hidden fields for latitude & longitude -->
                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">

                    <button type="submit" class="btn btn-primary w-100">Find Nearest Pharmacy</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Geolocation Script -->
    <script>
        // Automatically get user's location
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
