<?php
session_start();
require 'connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Get pharmacy by email
    $stmt = $conn->prepare("SELECT pharmacy_id, pharmacy_name, password FROM pharmacies WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();

        // Verify hashed password
        if (password_verify($password, $row['password'])) {
            $_SESSION['pharmacy_id'] = $row['pharmacy_id'];
            $_SESSION['pharmacy_name'] = $row['pharmacy_name'];
            header("Location: pharmacy_dashboard.php");
            exit;
        } else {
            $error = "Invalid email or password.";
        }
    } else {
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pharmacy Login</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body style="background-color: #f6f8f5ff;">
    <div class="container mt-5">
       
    


     <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php"><img src="p.png" alt="logo" width="40px" height="50px">Rwanda MediFinder</a>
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
<div class="d-flex justify-content-center align-items-center" style="height: 80vh; background-image: url('b.jpg');">
    <div class="card shadow-lg p-4" style="width: 350px; border-radius: 15px;">
        
        <h3 class="text-center mb-4" style="font-weight: bold; color:#007bff;">Pharmacy Login</h3>

        <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

        <form method="POST" action="">
            <div class="form-group mb-3">
                <label style="font-weight: 600;">Email</label>
                <input type="email" name="email" class="form-control" placeholder="Enter email" style="border-radius:10px;" required>
            </div>

            <div class="form-group mb-3">
                <label style="font-weight: 600;">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Enter password" style="border-radius:10px;" required>
            </div>

            <button type="submit" class="btn btn-primary w-100" style="border-radius: 10px; font-weight:600;">
                Login
            </button>
        </form>

        <p class="text-center mt-3">
            Don't have an account?  
            <a href="pharmacy_register.php" style="font-weight:600;">Register here</a>
        </p>

    </div>
</div>
</div>

</body>
</html>
