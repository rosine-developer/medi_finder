<?php
// Database configuration (updated)
$host = "sql202.infinityfree.com"; // Hostname provided
$port = 3306;                        // Optional port
$user = "if0_40663832";            // MySQL username
$password = "umurerwa20000";       // MySQL password
$database = "if0_40663832_medfinder"; // Selected database

// Create connection (including port)
$conn = mysqli_connect($host, $user, $password, $database, $port);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to avoid encoding issues
mysqli_set_charset($conn, "utf8");

?>
