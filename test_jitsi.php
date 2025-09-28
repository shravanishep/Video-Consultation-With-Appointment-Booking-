<?php
// Connect to DB
$conn = new mysqli("localhost", "root", "shravani@31", "hospital_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// When form is submitted
if(isset($_POST['book'])){
    $patient = $_POST['patient'];
    $doctor = $_POST['doctor'];

    // Generate unique room
    $room_name = "Consult_" . bin2hex(random_bytes(5));
    $jitsi_link = "https://meet.jit.si/" . $room_name;

    // Save to DB
    $stmt = $conn->prepare("INSERT INTO appointments (patient_name, doctor_name, jitsi_link) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $patient, $doctor, $jitsi_link);
    $stmt->execute();
    $stmt->close();

    echo "<h3>Appointment booked!</h3>";
    echo "Patient: $patient <br> Doctor: $doctor <br>";
    echo "Join the consultation: <a href='$jitsi_link' target='_blank'>$jitsi_link</a>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Jitsi Video Call</title>
</head>
<body>
<h2>Book Appointment (Test)</h2>
<form method="POST">
    Patient Name: <input type="text" name="patient" required><br><br>
    Doctor Name: <input type="text" name="doctor" required><br><br>
    <input type="submit" name="book" value="Book Consultation">
</form>
</body>
</html>
