<?php
session_start();
require 'connection.php';

// Admin auth
if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit;
}

// Messages
$msg = '';

// === Handle POST actions: update / delete ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Update Pharmacy
    if (isset($_POST['action']) && $_POST['action'] === 'update_pharmacy') {
        $id = intval($_POST['pharmacy_id']);
        $name = $_POST['pharmacy_name'] ?? '';
        $address = $_POST['address'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $location = $_POST['location'] ?? '';
        $latitude = $_POST['latitude'] ?? '';
        $longitude = $_POST['longitude'] ?? '';

        $stmt = $conn->prepare("UPDATE pharmacies SET pharmacy_name=?, address=?, email=?, phone=?, location=?, latitude=?, longitude=? WHERE pharmacy_id=?");
        $stmt->bind_param("sssssddi", $name, $address, $email, $phone, $location, $latitude, $longitude, $id);
        if($stmt->execute()){
            $msg = "Pharmacy updated successfully.";
        } else {
            $msg = "Error updating pharmacy: " . $stmt->error;
        }
    }

    // Delete Pharmacy
    if (isset($_POST['action']) && $_POST['action'] === 'delete_pharmacy') {
        $id = intval($_POST['pharmacy_id']);
        $stmt = $conn->prepare("DELETE FROM pharmacies WHERE pharmacy_id=?");
        $stmt->bind_param("i",$id);
        if($stmt->execute()){
            $msg = "Pharmacy deleted.";
        } else {
            $msg = "Error deleting pharmacy: " . $stmt->error;
        }
    }

    // Update Patient
    if (isset($_POST['action']) && $_POST['action'] === 'update_patient') {
        $id = intval($_POST['patient_id']);
        $name = $_POST['full_name'] ?? '';
        $national_id = $_POST['national_id'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $location = $_POST['location'] ?? '';
        $latitude = $_POST['latitude'] ?? '';
        $longitude = $_POST['longitude'] ?? '';

        $stmt = $conn->prepare("UPDATE patients SET full_name=?, national_id=?, phone=?, location=?, latitude=?, longitude=? WHERE patient_id=?");
        $stmt->bind_param("ssssddi", $name, $national_id, $phone, $location, $latitude, $longitude, $id);
        if($stmt->execute()){
            $msg = "Patient updated successfully.";
        } else {
            $msg = "Error updating patient: " . $stmt->error;
        }
    }

    // Delete Patient
    if (isset($_POST['action']) && $_POST['action'] === 'delete_patient') {
        $id = intval($_POST['patient_id']);
        $stmt = $conn->prepare("DELETE FROM patients WHERE patient_id=?");
        $stmt->bind_param("i",$id);
        if($stmt->execute()){
            $msg = "Patient deleted.";
        } else {
            $msg = "Error deleting patient: " . $stmt->error;
        }
    }

    // Update Reservation
    if (isset($_POST['action']) && $_POST['action'] === 'update_reservation') {
        $id = intval($_POST['reservation_id']);
        $status = $_POST['status'] ?? 'Pending';
        $quantity = intval($_POST['quantity'] ?? 1);
        $quality = $_POST['quality_needed'] ?? 'Generic';
        // Also allow editing medicine_name if needed:
        $medicine_name = $_POST['medicine_name'] ?? '';

        $stmt = $conn->prepare("UPDATE reservations SET status=?, quantity=?, quality_needed=?, medicine_name=? WHERE reservation_id=?");
        $stmt->bind_param("sisss", $status, $quantity, $quality, $medicine_name, $id);
        if($stmt->execute()){
            // Optionally create notification to patient about status change:
            if(in_array($status, ['Accepted','Rejected'])) {
                // fetch pharmacy_id and patient_id and pharmacy_name
                $get = $conn->prepare("SELECT pharmacy_id, patient_id, medicine_name FROM reservations WHERE reservation_id=?");
                $get->bind_param("i",$id);
                $get->execute();
                $info = $get->get_result()->fetch_assoc();
                if($info){
                    $ph_id = $info['pharmacy_id'];
                    $pa_id = $info['patient_id'];
                    $med = $info['medicine_name'];
                    // fetch pharmacy name
                    $g2 = $conn->prepare("SELECT pharmacy_name FROM pharmacies WHERE pharmacy_id=?");
                    $g2->bind_param("i",$ph_id);
                    $g2->execute();
                    $phrow = $g2->get_result()->fetch_assoc();
                    $phname = $phrow['pharmacy_name'] ?? 'the pharmacy';
                    $message = "Your reservation for '$med' has been $status by $phname.";
                    $ins = $conn->prepare("INSERT INTO notifications (pharmacy_id, patient_id, message, is_read) VALUES (?, ?, ?, 0)");
                    $ins->bind_param("iis",$ph_id, $pa_id, $message);
                    $ins->execute();
                }
            }
            $msg = "Reservation updated successfully.";
        } else {
            $msg = "Error updating reservation: " . $stmt->error;
        }
    }

    // Delete Reservation
    if (isset($_POST['action']) && $_POST['action'] === 'delete_reservation') {
        $id = intval($_POST['reservation_id']);
        $stmt = $conn->prepare("DELETE FROM reservations WHERE reservation_id=?");
        $stmt->bind_param("i",$id);
        if($stmt->execute()){
            $msg = "Reservation deleted.";
        } else {
            $msg = "Error deleting reservation: " . $stmt->error;
        }
    }
}

// === Handle search inputs (GET) ===
$pharmacy_search = $_GET['pharmacy_search'] ?? '';
$patient_search = $_GET['patient_search'] ?? '';
$reservation_search = $_GET['reservation_search'] ?? '';
$reservation_status = $_GET['reservation_status'] ?? '';

// === Fetch pharmacies ===
$pharmacies_query = "SELECT pharmacy_id, pharmacy_name, address, email, phone, location, latitude, longitude, created_at
    FROM pharmacies WHERE pharmacy_name LIKE ? ORDER BY pharmacy_name ASC";
$stmt1 = $conn->prepare($pharmacies_query);
$search_pharmacy = "%$pharmacy_search%";
$stmt1->bind_param("s", $search_pharmacy);
$stmt1->execute();
$pharmacies = $stmt1->get_result();

// === Fetch patients ===
$patients_query = "SELECT patient_id, full_name, national_id, phone, location, latitude, longitude, prescription_photo, created_at
    FROM patients WHERE full_name LIKE ? OR national_id LIKE ? ORDER BY full_name ASC";
$stmt2 = $conn->prepare($patients_query);
$search_patient = "%$patient_search%";
$stmt2->bind_param("ss", $search_patient, $search_patient);
$stmt2->execute();
$patients = $stmt2->get_result();

// === Fetch reservations with optional status filter ===
$reservations_query = "SELECT r.*, p.full_name AS patient_name, p.phone AS patient_phone, ph.pharmacy_name
    FROM reservations r
    JOIN patients p ON r.patient_id = p.patient_id
    JOIN pharmacies ph ON r.pharmacy_id = ph.pharmacy_id
    WHERE (p.full_name LIKE ? OR ph.pharmacy_name LIKE ?)";
$params = ["%$reservation_search%", "%$reservation_search%"];
$types = "ss";

if($reservation_status != ''){
    $reservations_query .= " AND r.status=?";
    $types .= "s";
    $params[] = $reservation_status;
}
$reservations_query .= " ORDER BY r.created_at DESC";

$stmt3 = $conn->prepare($reservations_query);
$stmt3->bind_param($types, ...$params);
$stmt3->execute();
$reservations = $stmt3->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Dashboard - Rwanda MediFinder</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
  <div class="container">
    <a class="navbar-brand" href="#">Admin Dashboard</a>
    <div class="ms-auto">
      <a href="admin_logout.php" class="btn btn-sm btn-danger">Logout</a>
    </div>
  </div>
</nav>

<div class="container mt-5 pt-4">
    <h2>Welcome, Admin!</h2>

    <?php if($msg): ?>
        <div class="alert alert-info"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Pharmacies -->
    <div class="mt-4">
        <h3>Pharmacies</h3>
        <form method="GET" class="mb-2">
            <input type="text" name="pharmacy_search" placeholder="Search pharmacy..." value="<?= htmlspecialchars($pharmacy_search) ?>" class="form-control w-50 d-inline">
            <button class="btn btn-primary">Search</button>
        </form>

        <?php if($pharmacies && $pharmacies->num_rows > 0): ?>
            <table class="table table-bordered">
                <thead class="table-primary">
                    <tr>
                        <th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Lat</th><th>Lng</th><th>Created</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($row = $pharmacies->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['pharmacy_name']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= htmlspecialchars($row['phone']) ?></td>
                        <td><?= htmlspecialchars($row['address']) ?></td>
                        <td><?= htmlspecialchars($row['latitude']) ?></td>
                        <td><?= htmlspecialchars($row['longitude']) ?></td>
                        <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                        <td>
                            <!-- Edit button triggers modal -->
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editPharmacyModal<?= $row['pharmacy_id'] ?>">Edit</button>
                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deletePharmacyModal<?= $row['pharmacy_id'] ?>">Delete</button>
                        </td>
                    </tr>

                    <!-- Edit Pharmacy Modal -->
                    <div class="modal fade" id="editPharmacyModal<?= $row['pharmacy_id'] ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog">
                        <div class="modal-content">
                          <form method="POST">
                            <div class="modal-header">
                              <h5 class="modal-title">Edit Pharmacy</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="action" value="update_pharmacy">
                                <input type="hidden" name="pharmacy_id" value="<?= $row['pharmacy_id'] ?>">
                                <div class="mb-2"><label>Name</label><input name="pharmacy_name" class="form-control" value="<?= htmlspecialchars($row['pharmacy_name']) ?>"></div>
                                <div class="mb-2"><label>Address</label><input name="address" class="form-control" value="<?= htmlspecialchars($row['address']) ?>"></div>
                                <div class="mb-2"><label>Email</label><input name="email" class="form-control" value="<?= htmlspecialchars($row['email']) ?>"></div>
                                <div class="mb-2"><label>Phone</label><input name="phone" class="form-control" value="<?= htmlspecialchars($row['phone']) ?>"></div>
                                <div class="mb-2"><label>Location</label><input name="location" class="form-control" value="<?= htmlspecialchars($row['location']) ?>"></div>
                                <div class="row">
                                  <div class="col"><div class="mb-2"><label>Latitude</label><input name="latitude" class="form-control" value="<?= htmlspecialchars($row['latitude']) ?>"></div></div>
                                  <div class="col"><div class="mb-2"><label>Longitude</label><input name="longitude" class="form-control" value="<?= htmlspecialchars($row['longitude']) ?>"></div></div>
                                </div>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                              <button type="submit" class="btn btn-primary">Save changes</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>

                    <!-- Delete Pharmacy Modal -->
                    <div class="modal fade" id="deletePharmacyModal<?= $row['pharmacy_id'] ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog">
                        <div class="modal-content">
                          <form method="POST">
                            <div class="modal-header">
                              <h5 class="modal-title">Delete Pharmacy</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="action" value="delete_pharmacy">
                                <input type="hidden" name="pharmacy_id" value="<?= $row['pharmacy_id'] ?>">
                                <p>Are you sure you want to delete <strong><?= htmlspecialchars($row['pharmacy_name']) ?></strong>?</p>
                                <p class="text-danger">This will remove the pharmacy and related data (if your DB is configured with cascade deletes).</p>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                              <button type="submit" class="btn btn-danger">Delete</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>

                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No pharmacies found.</p>
        <?php endif; ?>
    </div>

    <!-- Patients -->
    <div class="mt-5">
        <h3>Patients</h3>
        <form method="GET" class="mb-2">
            <input type="text" name="patient_search" placeholder="Search patient..." value="<?= htmlspecialchars($patient_search) ?>" class="form-control w-50 d-inline">
            <button class="btn btn-primary">Search</button>
        </form>

        <?php if($patients && $patients->num_rows > 0): ?>
            <table class="table table-bordered">
                <thead class="table-secondary">
                    <tr><th>Name</th><th>National ID</th><th>Phone</th><th>Location</th><th>Prescription</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php while($row = $patients->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><?= htmlspecialchars($row['national_id']) ?></td>
                        <td><?= htmlspecialchars($row['phone']) ?></td>
                        <td><?= htmlspecialchars($row['location']) ?></td>
                        <td><?php if($row['prescription_photo']!=''): ?><a href="<?= htmlspecialchars($row['prescription_photo']) ?>" target="_blank">View</a><?php else: ?>N/A<?php endif;?></td>
                        <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editPatientModal<?= $row['patient_id'] ?>">Edit</button>
                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deletePatientModal<?= $row['patient_id'] ?>">Delete</button>
                        </td>
                    </tr>

                    <!-- Edit Patient Modal -->
                    <div class="modal fade" id="editPatientModal<?= $row['patient_id'] ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog">
                        <div class="modal-content">
                          <form method="POST">
                            <div class="modal-header">
                              <h5 class="modal-title">Edit Patient</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="action" value="update_patient">
                                <input type="hidden" name="patient_id" value="<?= $row['patient_id'] ?>">
                                <div class="mb-2"><label>Name</label><input name="full_name" class="form-control" value="<?= htmlspecialchars($row['full_name']) ?>"></div>
                                <div class="mb-2"><label>National ID</label><input name="national_id" class="form-control" value="<?= htmlspecialchars($row['national_id']) ?>"></div>
                                <div class="mb-2"><label>Phone</label><input name="phone" class="form-control" value="<?= htmlspecialchars($row['phone']) ?>"></div>
                                <div class="mb-2"><label>Location</label><input name="location" class="form-control" value="<?= htmlspecialchars($row['location']) ?>"></div>
                                <div class="row">
                                  <div class="col"><div class="mb-2"><label>Latitude</label><input name="latitude" class="form-control" value="<?= htmlspecialchars($row['latitude']) ?>"></div></div>
                                  <div class="col"><div class="mb-2"><label>Longitude</label><input name="longitude" class="form-control" value="<?= htmlspecialchars($row['longitude']) ?>"></div></div>
                                </div>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                              <button type="submit" class="btn btn-primary">Save changes</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>

                    <!-- Delete Patient Modal -->
                    <div class="modal fade" id="deletePatientModal<?= $row['patient_id'] ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog">
                        <div class="modal-content">
                          <form method="POST">
                            <div class="modal-header">
                              <h5 class="modal-title">Delete Patient</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="action" value="delete_patient">
                                <input type="hidden" name="patient_id" value="<?= $row['patient_id'] ?>">
                                <p>Are you sure you want to delete <strong><?= htmlspecialchars($row['full_name']) ?></strong>?</p>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                              <button type="submit" class="btn btn-danger">Delete</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>

                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No patients found.</p>
        <?php endif; ?>
    </div>

    <!-- Reservations -->
    <div class="mt-5">
        <h3>Reservations</h3>
        <form method="GET" class="mb-2">
            <input type="text" name="reservation_search" placeholder="Search reservation..." value="<?= htmlspecialchars($reservation_search) ?>" class="form-control w-50 d-inline">
            <select name="reservation_status" class="form-select w-auto d-inline">
                <option value="">All Status</option>
                <option value="Pending" <?= $reservation_status=='Pending'?'selected':'' ?>>Pending</option>
                <option value="Accepted" <?= $reservation_status=='Accepted'?'selected':'' ?>>Accepted</option>
                <option value="Rejected" <?= $reservation_status=='Rejected'?'selected':'' ?>>Rejected</option>
            </select>
            <button class="btn btn-primary">Filter</button>
        </form>

        <?php if($reservations && $reservations->num_rows > 0): ?>
            <table class="table table-bordered">
                <thead class="table-success">
                    <tr><th>Patient</th><th>Pharmacy</th><th>Medicine</th><th>Qty</th><th>Quality</th><th>Status</th><th>Date</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php while($row = $reservations->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['patient_name']) ?></td>
                        <td><?= htmlspecialchars($row['pharmacy_name']) ?></td>
                        <td><?= htmlspecialchars($row['medicine_name']) ?></td>
                        <td><?= htmlspecialchars($row['quantity']) ?></td>
                        <td><?= htmlspecialchars($row['quality_needed']) ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editResModal<?= $row['reservation_id'] ?>">Edit</button>
                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteResModal<?= $row['reservation_id'] ?>">Delete</button>
                        </td>
                    </tr>

                    <!-- Edit Reservation Modal -->
                    <div class="modal fade" id="editResModal<?= $row['reservation_id'] ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog">
                        <div class="modal-content">
                          <form method="POST">
                            <div class="modal-header">
                              <h5 class="modal-title">Edit Reservation</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="action" value="update_reservation">
                                <input type="hidden" name="reservation_id" value="<?= $row['reservation_id'] ?>">
                                <div class="mb-2"><label>Medicine Name</label><input name="medicine_name" class="form-control" value="<?= htmlspecialchars($row['medicine_name']) ?>"></div>
                                <div class="mb-2"><label>Quantity</label><input type="number" name="quantity" class="form-control" value="<?= htmlspecialchars($row['quantity']) ?>"></div>
                                <div class="mb-2"><label>Quality</label>
                                    <select name="quality_needed" class="form-select">
                                        <option value="Generic" <?= $row['quality_needed']=='Generic'?'selected':'' ?>>Generic</option>
                                        <option value="Branded" <?= $row['quality_needed']=='Branded'?'selected':'' ?>>Branded</option>
                                    </select>
                                </div>
                                <div class="mb-2"><label>Status</label>
                                    <select name="status" class="form-select">
                                        <option value="Pending" <?= $row['status']=='Pending'?'selected':'' ?>>Pending</option>
                                        <option value="Accepted" <?= $row['status']=='Accepted'?'selected':'' ?>>Accepted</option>
                                        <option value="Rejected" <?= $row['status']=='Rejected'?'selected':'' ?>>Rejected</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                              <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>

                    <!-- Delete Reservation Modal -->
                    <div class="modal fade" id="deleteResModal<?= $row['reservation_id'] ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog">
                        <div class="modal-content">
                          <form method="POST">
                            <div class="modal-header">
                              <h5 class="modal-title">Delete Reservation</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="action" value="delete_reservation">
                                <input type="hidden" name="reservation_id" value="<?= $row['reservation_id'] ?>">
                                <p>Are you sure you want to delete this reservation for <strong><?= htmlspecialchars($row['medicine_name']) ?></strong> by <strong><?= htmlspecialchars($row['patient_name']) ?></strong>?</p>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                              <button type="submit" class="btn btn-danger">Delete</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>

                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No reservations found.</p>
        <?php endif; ?>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
