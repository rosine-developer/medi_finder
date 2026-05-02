<?php
include('connection.php');

if ($conn) {
    echo "Connected successfully to med_finder database!";
} else {
    echo "Connection failed!";
}
?>
