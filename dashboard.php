<?php
session_start();
include("../config.php");

// Debug: Check if admin is actually logged in
if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
    // Clear any invalid session data
    session_destroy();
    session_start();
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Hospital System</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="main-card mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Admin Dashboard</h2>
            <a href="logout.php" class="btn btn-outline-primary">Logout</a>
        </div>
        <h3 class="mb-3">All Appointments</h3>
        
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Slot</th>
                        <th>Video Call</th>
                        <th>Prescription</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT a.*, p.name as patient_name, d.name as doctor_name 
                            FROM appointments a 
                            JOIN patients p ON a.patient_id=p.id 
                            JOIN doctors d ON a.doctor_id=d.id";
                    
                    $res = $conn->query($sql);
                    
                    if ($res && $res->num_rows > 0) {
                        while($row = $res->fetch_assoc()){
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['patient_name']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['doctor_name']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['slot_time']) . "</td>";
                            echo "<td>";
                            if (!empty($row['jitsi_link'])) {
                                echo "<a href='" . htmlspecialchars($row['jitsi_link']) . "' target='_blank' class='btn btn-primary btn-sm'>Join Call</a>";
                            } else {
                                echo "<span class='text-muted'>No link available</span>";
                            }
                            echo "</td>";
                            echo "<td>" . htmlspecialchars($row['prescription'] ?? 'Not prescribed yet') . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' class='text-center text-muted'>No appointments found</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>