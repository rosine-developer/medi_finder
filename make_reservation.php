<?php
require 'connection.php';

$full_name = $_POST['full_name'] ?? '';
$national_id = $_POST['national_id'] ?? '';
$phone = $_POST['phone'] ?? '';
$location = $_POST['location'] ?? '';
$pharmacy_id = $_POST['pharmacy_id'] ?? 0;
$medicine_id = $_POST['medicine_id'] ?? 0;
$medicine_name = $_POST['medicine_name'] ?? '';
$photo = $_POST['photo'] ?? '';
$quantity = $_POST['quantity'] ?? 1;
$quality_needed = $_POST['quality_needed'] ?? 'Generic';

if(empty($full_name) || empty($national_id) || empty($phone) ){
    die("<div class='container mt-5'><div class='alert alert-danger'>All fields are required.</div></div>");
}

// Insert patient
$stmt_p = $conn->prepare("INSERT INTO patients(full_name,national_id,phone,location,prescription_photo)
VALUES(?,?,?,?,?)");
$stmt_p->bind_param("sssss", $full_name, $national_id, $phone, $location, $photo);

if(!$stmt_p->execute()){
    die("<div class='container mt-5'><div class='alert alert-danger'>Failed to save patient.</div></div>");
}

$patient_id = $stmt_p->insert_id;

// Check medicine stock
$check = $conn->prepare("SELECT quantity FROM medicines WHERE medicine_id=?");
$check->bind_param("i",$medicine_id);
$check->execute();
$res = $check->get_result();
$data = $res->fetch_assoc();

if($data['quantity'] < $quantity){
    die("<div class='container mt-5'><div class='alert alert-danger'>Not enough stock.</div></div>");
}

// Insert reservation
$stmt_r = $conn->prepare("
INSERT INTO reservations(patient_id,pharmacy_id,medicine_name,photo,location,quality_needed,status)
VALUES(?,?,?,?,?,?, 'Pending')
");
$stmt_r->bind_param("iissss", $patient_id, $pharmacy_id, $medicine_name, $photo, $location, $quality_needed);

$stmt_r->execute();

// Notify pharmacy
$message = "New reservation for $medicine_name by $full_name";
$notif = $conn->prepare("INSERT INTO notifications(pharmacy_id,patient_id,message,is_read) VALUES(?,?,?,0)");
$notif->bind_param("iis", $pharmacy_id, $patient_id, $message);
$notif->execute();

echo "
<div class='container mt-5'>
    <div class='alert alert-success'>Reservation successful. Pharmacy notified!</div>
    <a href='index.php' class='btn btn-primary'>Back</a>
</div>";
?>
