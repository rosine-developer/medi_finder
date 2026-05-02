<?php
require 'connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $pharmacy_name = $_POST['pharmacy_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];
    $location = $_POST['location'];  // NEW
    $password = $_POST['password'];

    // HASH PASSWORD
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // INSERT QUERY
    $stmt = $conn->prepare("
        INSERT INTO pharmacies (pharmacy_name, email, password, phone, address, latitude, longitude, location)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if(!$stmt){
        die("SQL ERROR: " . $conn->error);
    }

    $stmt->bind_param("ssssssss", 
        $pharmacy_name, 
        $email, 
        $hashed_password, 
        $phone, 
        $address, 
        $latitude, 
        $longitude,
        $location   // NEW
    );

    if ($stmt->execute()) {
        echo "<div class='alert alert-success'>Pharmacy registered successfully! 
              <a href='pharmacy_login.php'>Login here</a></div>";
    } else {
        echo "<div class='alert alert-danger'>Error: " . $stmt->error . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pharmacy Registration</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body class="container mt-5">

<h2>Register Pharmacy</h2>

<form method="POST" action="" class="mt-3">

    <input type="text" name="pharmacy_name" class="form-control mb-2" placeholder="Pharmacy Name" required>

    <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>

    <input type="text" name="phone" class="form-control mb-2" placeholder="Phone Number" required>

    <!-- NEW FIELD ADDED HERE -->
    <input type="text" name="location" class="form-control mb-2" placeholder="General Location (e.g., Kigali, Nyarugenge)" required>

    <input type="text" name="address" class="form-control mb-2" placeholder="Pharmacy Address (e.g., KG 12 St)" required>

    <input type="text" name="latitude" class="form-control mb-2" placeholder="Latitude (e.g., -1.9355)" required>

    <input type="text" name="longitude" class="form-control mb-2" placeholder="Longitude (e.g., 30.0915)" required>

    <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>

    <button type="submit" class="btn btn-primary w-100">Register Pharmacy</button>

</form>

</body>
</html>
