

<?php
session_start();
header('Content-Type: application/json');
include("config.php");

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
	exit;
}

// Check login
if (!isset($_SESSION['patient_id'])) {
	echo json_encode(['success' => false, 'error' => 'Not logged in.']);
	exit;
}

$patient_id = $_SESSION['patient_id'];
$doctor_id = isset($_POST['doctor_id']) ? intval($_POST['doctor_id']) : 0;
if (!$doctor_id) {
	echo json_encode(['success' => false, 'error' => 'Doctor ID required.']);
	exit;
}

// Check doctor exists
$doctor_query = $conn->prepare("SELECT name FROM doctors WHERE id = ?");
$doctor_query->bind_param("i", $doctor_id);
$doctor_query->execute();
$doctor_result = $doctor_query->get_result();
if ($doctor_result->num_rows === 0) {
	echo json_encode(['success' => false, 'error' => 'Doctor not found.']);
	exit;
}
$doctor = $doctor_result->fetch_assoc();

// Generate slot and Jitsi link
$slot_time = date("Y-m-d H:i:s", strtotime("+1 hour"));
$room_name = "Consult_".bin2hex(random_bytes(5));
$jitsi_link = "https://meet.jit.si/".$room_name;
$status = "scheduled";

// Insert appointment
$stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, slot_time, jitsi_link, status) VALUES (?,?,?,?,?)");
$stmt->bind_param("iisss", $patient_id, $doctor_id, $slot_time, $jitsi_link, $status);
if ($stmt->execute()) {
	echo json_encode([
		'success' => true,
		'appointment_id' => $conn->insert_id,
		'slot_time' => $slot_time,
		'jitsi_link' => $jitsi_link,
		'doctor_name' => $doctor['name']
	]);
} else {
	echo json_encode(['success' => false, 'error' => 'Failed to book appointment.']);
}
$stmt->close();
$doctor_query->close();
?>
