<?php
require 'connection.php'; 

$medicine_name = $_POST['medicine_name'] ?? '';
$latitude = $_POST['latitude'] ?? '';
$longitude = $_POST['longitude'] ?? '';

$photo_path = '';
if(!empty($_FILES['prescription_photo']['name'])){
    $filename = time().'_'.$_FILES['prescription_photo']['name'];
    $target_dir = 'uploads/';
    if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    $target_file = $target_dir . $filename;
    if(move_uploaded_file($_FILES['prescription_photo']['tmp_name'], $target_file)){
        $photo_path = $target_file;
    }
}

if($medicine_name == '' && $photo_path == ''){
    die("<div class='container mt-5'><p class='text-danger'>Enter medicine OR upload prescription.</p></div>");
}

// Haversine formula to calculate distance
if($medicine_name != ''){
    $query = "SELECT m.*, p.pharmacy_name, p.address, p.phone, p.latitude, p.longitude,
        (6371 * acos(cos(radians(?)) * cos(radians(p.latitude)) 
        * cos(radians(p.longitude) - radians(?)) + sin(radians(?)) * sin(radians(p.latitude))))
        AS distance
        FROM medicines m
        JOIN pharmacies p ON m.pharmacy_id = p.pharmacy_id
        WHERE m.name LIKE ? AND m.quantity > 0
        ORDER BY distance ASC";

    $stmt = $conn->prepare($query);
    $search = "%$medicine_name%";
    $stmt->bind_param("ddds", $latitude, $longitude, $latitude, $search);
}
else{
    $query = "SELECT m.*, p.pharmacy_name, p.address, p.phone, p.latitude, p.longitude,
        (6371 * acos(cos(radians(?)) * cos(radians(p.latitude)) 
        * cos(radians(p.longitude) - radians(?)) + sin(radians(?)) * sin(radians(p.latitude))))
        AS distance
        FROM medicines m
        JOIN pharmacies p ON m.pharmacy_id = p.pharmacy_id
        WHERE m.quantity > 0
        ORDER BY distance ASC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("ddd", $latitude, $longitude, $latitude);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Search Results - Rwanda MediFinder</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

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


<div class="container mt-5">
    <h2>Search Results<?php if($medicine_name != '') echo " for '".htmlspecialchars($medicine_name)."'"; ?></h2>

    <div class="row mt-4">
        <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <div class="col-md-6 mb-3">
                    <div class="card p-3">
                        <h5><?php echo htmlspecialchars($row['pharmacy_name']); ?></h5>

                        <p>
                            <strong>Medicine:</strong> <?php echo htmlspecialchars($row['name']); ?><br>
                            <strong>Quality:</strong> <?php echo htmlspecialchars($row['quality']); ?><br>
                            <strong>Price:</strong> RWF <?php echo number_format($row['price']); ?><br>
                            <strong>Quantity:</strong> <?php echo htmlspecialchars($row['quantity']); ?><br>
                            <strong>Address:</strong> <?php echo htmlspecialchars($row['address']); ?><br>
                            <strong>Distance:</strong> <?php echo round($row['distance'],2); ?> km
                        </p>

                        <details>
                            <summary class="btn btn-outline-primary">Make Reservation (Optional)</summary>

                            <form action="make_reservation.php" method="POST" class="mt-2">
                                <input type="text" name="full_name" class="form-control mb-2" placeholder="Full Name" required>
                                <input type="text" name="national_id" class="form-control mb-2" placeholder="National ID" required>
                                <input type="text" name="phone" class="form-control mb-2" placeholder="Phone Number" required>

                                <!-- Automatically filled patient location -->
                                <input type="hidden" name="location" id="location_field">

                                <input type="hidden" name="pharmacy_id" value="<?php echo $row['pharmacy_id']; ?>">
                                <input type="hidden" name="medicine_id" value="<?php echo $row['medicine_id']; ?>">
                                <input type="hidden" name="medicine_name" value="<?php echo $row['name']; ?>">
                                <input type="hidden" name="photo" value="<?php echo $photo_path; ?>">

                                <input type="number" name="quantity" class="form-control mb-2" placeholder="Quantity" required>

                                <select name="quality_needed" class="form-select mb-2">
                                    <option value="Generic">Generic</option>
                                    <option value="Branded">Branded</option>
                                </select>

                                <button class="btn btn-success w-100">Reserve</button>
                            </form>
                        </details>

                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-danger">No pharmacies found.</p>
        <?php endif; ?>
    </div>
</div>

<script>
    // Use browser geolocation to set patient location
    if(navigator.geolocation){
        navigator.geolocation.getCurrentPosition(function(position){
            const loc = position.coords.latitude + ', ' + position.coords.longitude;
            document.getElementById('location_field').value = loc;
        });
    }
</script>

</body>
</html>
