<?php
session_start();
require 'connection.php';

// Check if pharmacy is logged in
if(!isset($_SESSION['pharmacy_id'])){
    header("Location: pharmacy_login.php");
    exit;
}

$pharmacy_id = $_SESSION['pharmacy_id'];

// --- Handle adding new medicine ---
if(isset($_POST['add_medicine'])){
    $name = $_POST['name'] ?? '';
    $category = $_POST['category'] ?? '';
    $description = $_POST['description'] ?? '';
    $quality = $_POST['quality'] ?? '';
    $price = $_POST['price'] ?? 0;
    $quantity = $_POST['quantity'] ?? 0;

    if($name && $category && $description && $quality && $price > 0 && $quantity > 0){
        $stmt = $conn->prepare("INSERT INTO medicines (pharmacy_id, name, category, description, quality, price, quantity) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if(!$stmt){
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("issssdi", $pharmacy_id, $name, $category, $description, $quality, $price, $quantity);
        if($stmt->execute()){
            $msg = "Medicine added successfully!";
        } else {
            $msg = "Failed to add medicine: " . $stmt->error;
        }
    } else {
        $msg = "Please fill in all fields correctly.";
    }
}

// --- Handle reservation status update ---
if(isset($_POST['reservation_id']) && isset($_POST['new_status'])){
    $reservation_id = $_POST['reservation_id'];
    $new_status = $_POST['new_status'];

    // Update reservation status
    $stmt = $conn->prepare("UPDATE reservations SET status=? WHERE reservation_id=? AND pharmacy_id=?");
    $stmt->bind_param("sii", $new_status, $reservation_id, $pharmacy_id);
    $stmt->execute();

    // --- Send notification to patient ---
    $stmt_res = $conn->prepare("
        SELECT medicine_name, patient_id 
        FROM reservations 
        WHERE reservation_id=? AND pharmacy_id=?
    ");
    $stmt_res->bind_param("ii", $reservation_id, $pharmacy_id);
    $stmt_res->execute();
    $res_info = $stmt_res->get_result()->fetch_assoc();

    if($res_info){
        $medicine_name = $res_info['medicine_name'];
        $patient_id = $res_info['patient_id'];
        $message = "Your reservation for '$medicine_name' has been $new_status by the pharmacy.";

        $stmt_notif = $conn->prepare("INSERT INTO notifications (pharmacy_id, patient_id, message, is_read) VALUES (?, ?, ?, 0)");
        $stmt_notif->bind_param("iis", $pharmacy_id, $patient_id, $message);
        $stmt_notif->execute();
    }
}

// --- Fetch reservations for this pharmacy ---
$stmt = $conn->prepare("SELECT r.*, p.full_name, p.national_id, p.phone 
                        FROM reservations r
                        JOIN patients p ON r.patient_id = p.patient_id
                        WHERE r.pharmacy_id=? 
                        ORDER BY r.created_at DESC");
$stmt->bind_param("i", $pharmacy_id);
$stmt->execute();
$reservations = $stmt->get_result();

// --- Fetch medicines added by this pharmacy ---
$stmt2 = $conn->prepare("SELECT * FROM medicines WHERE pharmacy_id=? ORDER BY name ASC");
$stmt2->bind_param("i", $pharmacy_id);
$stmt2->execute();
$medicines = $stmt2->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pharmacy Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

 <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="pharmacy_dashboard.php">Pharmacy Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Patient</a></li>
                    <li class="nav-item"><a class="nav-link" href="pharmacy_login.php">Pharmacy Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin_login.php">Admin Login</a></li>
                     <li class="nav-item"><a class="nav-link" href="notifications.php">Notifications</a></li>
                    <li class="nav-item"><a class="nav-link" href="pharmacy_logout.php">Logout</a></li>
                    </ul>
            </div>
        </div>
    </nav>

<!-- <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
    <div class="container">
        
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                
            </ul>
        </div>
    </div>
</nav> -->

<div class="container mt-5 pt-5">
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['pharmacy_name']); ?>!</h2>

    <?php if(isset($msg)) echo "<div class='alert alert-info mt-3'>$msg</div>"; ?>

    <!-- Reservations Table -->
    <h3 class="mt-4">Reservations</h3>
    <?php if($reservations->num_rows > 0): ?>
        <table class="table table-bordered mt-2">
            <thead class="table-primary">
                <tr>
                    <th>Patient Name</th>
                    <th>National ID</th>
                    <th>Phone</th>
                    <th>Medicine</th>
                    <th>Quantity</th>
                    <th>Quality</th>
                    <th>Photo</th>
                    <th>Status</th>
                    <th>Action</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $reservations->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['national_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['medicine_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                        <td><?php echo htmlspecialchars($row['quality_needed']); ?></td>
                        <td>
                            <?php if($row['photo'] != ''): ?>
                                <a href="<?php echo $row['photo']; ?>" target="_blank">View</a>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                        <td>
                            <?php if($row['status'] == 'Pending'): ?>
                                <form method="POST">
                                    <input type="hidden" name="reservation_id" value="<?php echo $row['reservation_id']; ?>">
                                    <select name="new_status" class="form-select mb-1">
                                        <option value="Accepted">Accept</option>
                                        <option value="Rejected">Reject</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-success w-100">Update</button>
                                </form>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d-m-Y H:i', strtotime($row['created_at'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-secondary mt-2">No reservations found.</p>
    <?php endif; ?>

    <!-- Add New Medicine Form -->
    <h3 class="mt-4">Add New Medicine</h3>
    <form method="POST" class="mt-2">
        <input type="hidden" name="add_medicine" value="1">
        <div class="mb-2">
            <input type="text" name="name" class="form-control" placeholder="Medicine Name" required>
        </div>
        <div class="mb-2">
            <input type="text" name="category" class="form-control" placeholder="Category" required>
        </div>
        <div class="mb-2">
            <textarea name="description" class="form-control" placeholder="Description" required></textarea>
        </div>
        <div class="mb-2">
            <select name="quality" class="form-select" required>
                <option value="Generic">Generic</option>
                <option value="Branded">Branded</option>
            </select>
        </div>
        <div class="mb-2">
            <input type="number" step="0.01" name="price" class="form-control" placeholder="Price (RWF)" required>
        </div>
        <div class="mb-2">
            <input type="number" name="quantity" class="form-control" placeholder="Quantity" required>
        </div>
        <button type="submit" class="btn btn-success">Add Medicine</button>
    </form>

    <!-- List of Added Medicines -->
    <h3 class="mt-4">My Medicines</h3>
    <?php if($medicines->num_rows > 0): ?>
        <table class="table table-bordered mt-2">
            <thead class="table-secondary">
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Quality</th>
                    <th>Price</th>
                    <th>Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php while($med = $medicines->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($med['name']); ?></td>
                        <td><?php echo htmlspecialchars($med['category']); ?></td>
                        <td><?php echo htmlspecialchars($med['description']); ?></td>
                        <td><?php echo htmlspecialchars($med['quality']); ?></td>
                        <td><?php echo number_format($med['price'],2); ?></td>
                        <td><?php echo htmlspecialchars($med['quantity']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-secondary mt-2">No medicines added yet.</p>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
