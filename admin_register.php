<?php
session_start();
require 'connection.php';

if(isset($_POST['register'])){
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if($username == '' || $password == '' || $confirm_password == ''){
        $error = "All fields are required!";
    } elseif($password !== $confirm_password){
        $error = "Passwords do not match!";
    } else {
        // Check if username exists
        $stmt = $conn->prepare("SELECT admin_id FROM admins WHERE username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if($result->num_rows > 0){
            $error = "Username already taken!";
        } else {
            // Insert new admin with hashed password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
            $stmt->bind_param("ss", $username, $hashed_password);
            if($stmt->execute()){
                $success = "Admin registered successfully! <a href='admin_login.php'>Login here</a>.";
            } else {
                $error = "Failed to register. Try again!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin Registration - Rwanda MediFinder</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container mt-5">
    <h2>Admin Registration</h2>

    <?php 
    if(!empty($error)) echo "<div class='alert alert-danger'>$error</div>"; 
    if(!empty($success)) echo "<div class='alert alert-success'>$success</div>"; 
    ?>

    <form method="POST">
        <input type="text" name="username" class="form-control mb-2" placeholder="Username" required>
        <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
        <input type="password" name="confirm_password" class="form-control mb-2" placeholder="Confirm Password" required>
        <button type="submit" name="register" class="btn btn-success w-100">Register</button>
    </form>

    <p class="mt-2">Already have an account? <a href="admin_login.php">Login here</a>.</p>
</body>
</html>
