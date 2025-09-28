<?php
session_start();
include("../config.php");

// Check if patient is logged in
if(!isset($_SESSION['patient_id'])) {
    header("Location: login.php");
    exit;
}

$patient_id = $_SESSION['patient_id'];
$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;
$error = '';
$success = false;
$appointment_details = null;
$payment_done = false;

// Get doctor details

$doctor_query = $conn->prepare("SELECT name, specialist FROM doctors WHERE id = ?");
if ($doctor_query === false) {
    $error = "Database error: Unable to prepare doctor query.";
    $doctor_result = false;
} else {
    $doctor_query->bind_param("i", $doctor_id);
    $doctor_query->execute();
    $doctor_result = $doctor_query->get_result();
}

if(!$doctor_result || $doctor_result->num_rows === 0) {
    $error = "Doctor not found.";
} else {
    $doctor = $doctor_result->fetch_assoc();
    $doctor['specialization'] = $doctor['specialist'];
    if(isset($_POST['book_appointment'])) {
        $slot_time = $_POST['slot_time'];
        if (strtotime($slot_time) < time()) {
            $error = "Please select a valid future slot.";
        } else {
            // Save slot in session for payment step
            $_SESSION['pending_slot_time'] = $slot_time;
            $_SESSION['pending_doctor_id'] = $doctor_id;
            $payment_done = false;
        }
    }

    // Handle payment step
    if(isset($_POST['pay_now'])) {
        $slot_time = $_SESSION['pending_slot_time'];
        $doctor_id = $_SESSION['pending_doctor_id'];
        // Generate unique Jitsi link
        $room_name = "Consult_".bin2hex(random_bytes(5));
        $jitsi_link = "https://meet.jit.si/".$room_name;
        $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, slot_time, jitsi_link, status, paid) VALUES (?,?,?,?,?,?)");
        $status = "scheduled";
        $paid = 1;
        $stmt->bind_param("iisssi", $patient_id, $doctor_id, $slot_time, $jitsi_link, $status, $paid);
        if($stmt->execute()) {
            $appointment_id = $conn->insert_id;
            $success = true;
            $payment_done = true;
            $appointment_details = [
                'id' => $appointment_id,
                'slot_time' => $slot_time,
                'jitsi_link' => $jitsi_link,
                'doctor_name' => $doctor['name'],
                'specialization' => $doctor['specialization']
            ];
            unset($_SESSION['pending_slot_time']);
            unset($_SESSION['pending_doctor_id']);
        } else {
            $error = "Failed to book appointment. Please try again.";
        }
        $stmt->close();
    }
}
$doctor_query->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - Hospital System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .appointment-container {
            max-width: 500px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        
        .appointment-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            text-align: center;
            padding: 1.5rem;
        }
        
        .medical-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 1.8rem;
        }
        
        .success-icon {
            background: linear-gradient(135deg, #48bb78, #38a169);
        }
        
        .doctor-info {
            background: linear-gradient(135deg, #e6fffa, #b2f5ea);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #38b2ac;
        }
        
        .appointment-details {
            background: linear-gradient(135deg, #fef5e7, #fed7aa);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #f6ad55;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #48bb78, #38a169);
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(72, 187, 120, 0.4);
        }
        
        .btn-outline-secondary {
            border: 2px solid #a0aec0;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .alert {
            border-radius: 8px;
            border: none;
            font-size: 0.9rem;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .detail-item i {
            margin-right: 0.5rem;
            color: #667eea;
        }
        
        @media (max-width: 576px) {
            .appointment-container {
                padding: 1rem;
            }
            
            .card-header {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-12">
                <div class="appointment-container">
                    <div class="appointment-card">
                        <?php if($success && $appointment_details): ?>
                            <!-- Success State -->
                            <div class="card-header">
                                <div class="medical-icon success-icon">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                                <h3 class="text-success mb-0">Appointment Confirmed!</h3>
                            </div>
                            
                            <div class="card-body p-4">
                                <div class="appointment-details">
                                    <h5 class="mb-3"><i class="bi bi-calendar-check me-2"></i>Appointment Details</h5>
                                    <div class="detail-item">
                                        <i class="bi bi-person-check"></i>
                                        <strong>Doctor:</strong> &nbsp;Dr. <?php echo htmlspecialchars($appointment_details['doctor_name']); ?>
                                    </div>
                                    <div class="detail-item">
                                        <i class="bi bi-heart-pulse"></i>
                                        <strong>Specialization:</strong> &nbsp;<?php echo htmlspecialchars($appointment_details['specialization']); ?>
                                    </div>
                                    <div class="detail-item">
                                        <i class="bi bi-clock"></i>
                                        <strong>Time:</strong> &nbsp;<?php echo date('M d, Y \a\t g:i A', strtotime($appointment_details['slot_time'])); ?>
                                    </div>
                                    <div class="detail-item">
                                        <i class="bi bi-hash"></i>
                                        <strong>Appointment ID:</strong> &nbsp;#<?php echo $appointment_details['id']; ?>
                                    </div>
                                </div>
                                
                                <div class="text-center">
                                    <a href="<?php echo $appointment_details['jitsi_link']; ?>" 
                                       target="_blank" 
                                       class="btn btn-success me-2 mb-2">
                                        <i class="bi bi-camera-video me-2"></i>Join Video Consultation
                                    </a>
                                    <a href="dashboard.php" class="btn btn-outline-secondary mb-2">
                                        <i class="bi bi-house me-2"></i>Back to Dashboard
                                    </a>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="cancel_appointment_id" value="<?php echo $appointment_details['id']; ?>">
                                        <button type="submit" class="btn btn-danger mb-2">Cancel Appointment</button>
                                    </form>
                                </div>
                                
                                <div class="alert alert-info mt-3">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <small>Please join the video consultation at your scheduled time. Save this link for future reference.</small>
                                </div>
                            </div>
                            
                        <?php elseif($error): ?>
                            <!-- Error State -->
                            <div class="card-header">
                                <div class="medical-icon" style="background: linear-gradient(135deg, #f56565, #e53e3e);">
                                    <i class="bi bi-exclamation-triangle"></i>
                                </div>
                                <h3 class="text-danger mb-0">Booking Error</h3>
                            </div>
                            
                            <div class="card-body p-4">
                                <div class="alert alert-danger">
                                    <i class="bi bi-exclamation-circle me-2"></i><?php echo $error; ?>
                                </div>
                                <div class="text-center">
                                    <a href="doctors.php" class="btn btn-primary">
                                        <i class="bi bi-arrow-left me-2"></i>Back to Doctors
                                    </a>
                                </div>
                            </div>
                            
                        <?php elseif($payment_done === false && isset($_POST['book_appointment']) && empty($error)): ?>
                            <!-- Payment Step -->
                            <div class="card-header">
                                <div class="medical-icon success-icon">
                                    <i class="bi bi-cash-coin"></i>
                                </div>
                                <h3 class="text-success mb-0">Payment</h3>
                            </div>
                            <div class="card-body p-4">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <small>Consultation Fee: <strong>₹<?php echo htmlspecialchars($doctor['fee']); ?></strong></small>
                                </div>
                                <form method="POST" class="text-center">
                                    <button type="submit" name="pay_now" class="btn btn-success">
                                        <i class="bi bi-credit-card me-2"></i>Pay Now
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <!-- Booking Confirmation State -->
                            <div class="card-header">
                                <div class="medical-icon">
                                    <i class="bi bi-calendar-plus"></i>
                                </div>
                                <h3 class="text-primary mb-0">Book Appointment</h3>
                            </div>
                            
                            <div class="card-body p-4">
                                <div class="doctor-info">
                                    <h5 class="mb-2"><i class="bi bi-person-badge me-2"></i>Doctor Information</h5>
                                    <div class="detail-item">
                                        <i class="bi bi-person"></i>
                                        <strong>Dr. <?php echo htmlspecialchars($doctor['name']); ?></strong>
                                    </div>
                                    <div class="detail-item">
                                        <i class="bi bi-heart-pulse"></i>
                                        <?php echo htmlspecialchars($doctor['specialization']); ?>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <small>Your appointment will be scheduled for 1 hour from now with video consultation access.</small>
                                </div>
                                
                                <form method="POST" class="text-center">
                                    <div class="mb-3">
                                        <label for="slot_time" class="form-label"><i class="bi bi-clock me-2"></i>Select Slot Time</label>
                                        <input type="datetime-local" class="form-control" id="slot_time" name="slot_time" min="<?php echo date('Y-m-d\TH:i', strtotime('+1 hour')); ?>" required>
                                    </div>
                                    <button type="submit" name="book_appointment" class="btn btn-primary me-2">
                                        <i class="bi bi-calendar-check me-2"></i>Confirm Booking
                                    </button>
                                    <a href="doctors.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-left me-2"></i>Cancel
                                    </a>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>