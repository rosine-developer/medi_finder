<?php
require 'connection.php';

// Handle search input
$search_name = $_GET['search_name'] ?? '';

// Prepare query with optional search
if($search_name != ''){
    $stmt = $conn->prepare("
        SELECT r.reservation_id, r.status, r.created_at, r.medicine_name, r.quantity, r.quality_needed, r.photo,
               p.full_name AS patient_name, p.national_id, p.phone AS patient_phone,
               ph.pharmacy_name, ph.address AS pharmacy_address, ph.phone AS pharmacy_phone
        FROM reservations r
        JOIN patients p ON r.patient_id = p.patient_id
        JOIN pharmacies ph ON r.pharmacy_id = ph.pharmacy_id
        WHERE p.full_name LIKE ?
        ORDER BY r.created_at DESC
    ");
    $search_param = "%$search_name%";
    $stmt->bind_param("s", $search_param);
} else {
    $stmt = $conn->prepare("
        SELECT r.reservation_id, r.status, r.created_at, r.medicine_name, r.quantity, r.quality_needed, r.photo,
               p.full_name AS patient_name, p.national_id, p.phone AS patient_phone,
               ph.pharmacy_name, ph.address AS pharmacy_address, ph.phone AS pharmacy_phone
        FROM reservations r
        JOIN patients p ON r.patient_id = p.patient_id
        JOIN pharmacies ph ON r.pharmacy_id = ph.pharmacy_id
        ORDER BY r.created_at DESC
    ");
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reservation Notifications - Rwanda MediFinder</title>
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
                <li class="nav-item position-relative">
                    <a class="nav-link" href="notifications.php">
                         Notifications 
                    <span id="notifCount" class="badge bg-success position-absolute top-0 start-100 translate-middle">
                      0
                    </span>
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <h2>Reservation Notifications</h2>

    <!-- Search Form -->
    <form method="GET" class="row g-2 mt-3 mb-3">
        <div class="col-md-8">
            <input type="text" name="search_name" class="form-control" placeholder="Search by your name" value="<?php echo htmlspecialchars($search_name); ?>">
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-primary w-100">Search</button>
        </div>
    </form>

    <?php if($result && $result->num_rows > 0): ?>
        <table class="table table-bordered mt-3">
            <thead class="table-primary">
                <tr>
                    <th>Patient Name</th>
                    <th>Patient ID</th>
                    <th>Phone</th>
                    <th>Pharmacy Name</th>
                    <th>Pharmacy Address</th>
                    <th>Medicine</th>
                    <th>Quantity</th>
                    <th>Quality</th>
                    <th>Status</th>
                    <th>Photo</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['national_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['patient_phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['pharmacy_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['pharmacy_address']); ?></td>
                        <td><?php echo htmlspecialchars($row['medicine_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                        <td><?php echo htmlspecialchars($row['quality_needed']); ?></td>
                        <td>
                            <?php 
                                if($row['status'] == 'Pending') echo "Pending";
                                elseif($row['status'] == 'Accepted') echo "<span class='text-success'>Accepted</span>";
                                elseif($row['status'] == 'Rejected') echo "<span class='text-danger'>Rejected</span>";
                            ?>
                        </td>
                        <td>
                            <?php if($row['photo'] != ''): ?>
                                <a href="<?php echo $row['photo']; ?>" target="_blank">View</a>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d-m-Y H:i', strtotime($row['created_at'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-secondary mt-3">No pharmacies or reservations found.</p>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
