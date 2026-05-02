<?php
session_start();
require 'connection.php';

if(isset($_POST['login'])){
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if($username == '' || $password == ''){
        $error = "All fields are required!";
    } else {
        // Fetch admin by username
        $stmt = $conn->prepare("SELECT admin_id, username, password FROM admins WHERE username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows === 1){
            $admin = $result->fetch_assoc();
            // Verify password
            if(password_verify($password, $admin['password'])){
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_username'] = $admin['username'];
                header("Location: admin_dashboard.php");
                exit;
            } else {
                $error = "Invalid username or password!";
            }
        } else {
            $error = "Invalid username or password!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin Login - Rwanda MediFinder</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container mt-5">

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


   <div class="d-flex justify-content-center align-items-center" 
     style="height: 80vh; background:#f2f4f7;">
    
    <div class="card shadow-lg p-4" style="width: 350px; border-radius: 15px;">
        
        <h3 class="text-center mb-4" style="font-weight: bold; color:#0d6efd;">
            Admin Login
        </h3>

        <?php 
        if(!empty($error)) {
            echo "<div class='alert alert-danger'>$error</div>";
        }
        ?>

        <form method="POST">

            <div class="form-group mb-3">
                <label style="font-weight: 600;">Username</label>
                <input type="text" name="username" class="form-control" 
                       placeholder="Enter username" 
                       style="border-radius:10px;" required>
            </div>

            <div class="form-group mb-3">
                <label style="font-weight: 600;">Password</label>
                <input type="password" name="password" class="form-control" 
                       placeholder="Enter password" 
                       style="border-radius:10px;" required>
            </div>

            <button type="submit" name="login" 
                    class="btn btn-primary w-100"
                    style="border-radius: 10px; font-weight:600;">
                Login
            </button>
        </form>

        <p class="text-center mt-3">
            Don't have an account? 
            <a href="admin_register.php" style="font-weight:600;">
                Register here
            </a>
        </p>

    </div>
</div>

</body>
</html>
