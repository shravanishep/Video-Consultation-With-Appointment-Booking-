<?php
session_start();
include("../config.php");

// Check if doctor is logged in
if(!isset($_SESSION['doctor_id'])) {
    header("Location: doctor_login.php");
    exit;
}

$doctor_id = $_SESSION['doctor_id'];
$appointment_id = isset($_GET['appt_id']) ? intval($_GET['appt_id']) : 0;
$error = '';
$success = false;
$appointment = null;

// Get appointment details
if($appointment_id) {
    $appt_query = $conn->prepare("
        SELECT a.*, p.name as patient_name, p.email as patient_email, d.name as doctor_name
        FROM appointments a 
        JOIN patients p ON a.patient_id = p.id 
        JOIN doctors d ON a.doctor_id = d.id 
        WHERE a.id = ? AND a.doctor_id = ?
    ");
    $appt_query->bind_param("ii", $appointment_id, $doctor_id);
    $appt_query->execute();
    $result = $appt_query->get_result();
    
    if($result->num_rows > 0) {
        $appointment = $result->fetch_assoc();
    } else {
        $error = "Appointment not found or access denied.";
    }
    $appt_query->close();
}

// Handle prescription submission
if(isset($_POST['save_prescription']) && $appointment) {
    $prescription = trim($_POST['prescription']);
    $diagnosis = trim($_POST['diagnosis']);
    $notes = trim($_POST['notes']);
    
    if(empty($prescription)) {
        $error = "Prescription cannot be empty.";
    } else {
        $stmt = $conn->prepare("UPDATE appointments SET prescription = ?, diagnosis = ?, doctor_notes = ? WHERE id = ?");
        $stmt->bind_param("sssi", $prescription, $diagnosis, $notes, $appointment_id);
        
        if($stmt->execute()) {
            $success = true;
            // Refresh appointment data
            $appointment['prescription'] = $prescription;
            $appointment['diagnosis'] = $diagnosis;
            $appointment['doctor_notes'] = $notes;
        } else {
            $error = "Failed to save prescription. Please try again.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Prescription - Hospital System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .prescription-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        
        .prescription-card {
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
        
        .patient-info {
            background: linear-gradient(135deg, #e6fffa, #b2f5ea);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #38b2ac;
        }
        
        .form-control, .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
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
            width: 20px;
        }
        
        .prescription-preview {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            white-space: pre-wrap;
            font-family: 'Courier New', monospace;
            max-height: 200px;
            overflow-y: auto;
        }
        
        @media (max-width: 576px) {
            .prescription-container {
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
                <div class="prescription-container">
                    <div class="prescription-card">
                        <?php if($error): ?>
                            <!-- Error State -->
                            <div class="card-header">
                                <div class="medical-icon" style="background: linear-gradient(135deg, #f56565, #e53e3e);">
                                    <i class="bi bi-exclamation-triangle"></i>
                                </div>
                                <h3 class="text-danger mb-0">Error</h3>
                            </div>
                            
                            <div class="card-body p-4">
                                <div class="alert alert-danger">
                                    <i class="bi bi-exclamation-circle me-2"></i><?php echo $error; ?>
                                </div>
                                <div class="text-center">
                                    <a href="doctor_dashboard.php" class="btn btn-primary">
                                        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                                    </a>
                                </div>
                            </div>
                            
                        <?php elseif($success): ?>
                            <!-- Success State -->
                            <div class="card-header">
                                <div class="medical-icon success-icon">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                                <h3 class="text-success mb-0">Prescription Saved!</h3>
                            </div>
                            
                            <div class="card-body p-4">
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle me-2"></i>Prescription has been successfully saved and updated.
                                </div>
                                
                                <?php if($appointment['prescription']): ?>
                                    <div class="mb-3">
                                        <h6><i class="bi bi-prescription2 me-2"></i>Saved Prescription:</h6>
                                        <div class="prescription-preview"><?php echo htmlspecialchars($appointment['prescription']); ?></div>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="text-center">
                                    <a href="doctor_dashboard.php" class="btn btn-primary me-2">
                                        <i class="bi bi-house me-2"></i>Dashboard
                                    </a>
                                    <button onclick="window.print()" class="btn btn-outline-secondary">
                                        <i class="bi bi-printer me-2"></i>Print
                                    </button>
                                </div>
                            </div>
                            
                        <?php elseif($appointment): ?>
                            <!-- Prescription Form -->
                            <div class="card-header">
                                <div class="medical-icon">
                                    <i class="bi bi-prescription2"></i>
                                </div>
                                <h3 class="text-primary mb-0">Add Prescription</h3>
                            </div>
                            
                            <div class="card-body p-4">
                                <!-- Patient Information -->
                                <div class="patient-info">
                                    <h6 class="mb-3"><i class="bi bi-person-badge me-2"></i>Patient Information</h6>
                                    <div class="detail-item">
                                        <i class="bi bi-person"></i>
                                        <strong><?php echo htmlspecialchars($appointment['patient_name']); ?></strong>
                                    </div>
                                    <div class="detail-item">
                                        <i class="bi bi-envelope"></i>
                                        <?php echo htmlspecialchars($appointment['patient_email']); ?>
                                    </div>
                                    <div class="detail-item">
                                        <i class="bi bi-calendar"></i>
                                        <?php echo date('M d, Y \a\t g:i A', strtotime($appointment['slot_time'])); ?>
                                    </div>
                                    <div class="detail-item">
                                        <i class="bi bi-hash"></i>
                                        Appointment ID: #<?php echo $appointment['id']; ?>
                                    </div>
                                </div>
                                
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="diagnosis" class="form-label">
                                                <i class="bi bi-clipboard-pulse me-2"></i>Diagnosis
                                            </label>
                                            <input type="text" class="form-control" id="diagnosis" name="diagnosis" 
                                                   placeholder="Patient diagnosis" 
                                                   value="<?php echo isset($appointment['diagnosis']) ? htmlspecialchars($appointment['diagnosis']) : ''; ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="appointment_date" class="form-label">
                                                <i class="bi bi-calendar-check me-2"></i>Appointment Date
                                            </label>
                                            <input type="text" class="form-control" readonly 
                                                   value="<?php echo date('M d, Y', strtotime($appointment['slot_time'])); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="prescription" class="form-label">
                                            <i class="bi bi-prescription2 me-2"></i>Prescription *
                                        </label>
                                        <textarea class="form-control" id="prescription" name="prescription" 
                                                  placeholder="Enter detailed prescription including:&#10;- Medication names and dosages&#10;- Instructions for use&#10;- Duration of treatment&#10;- Any special notes" 
                                                  required><?php echo isset($appointment['prescription']) ? htmlspecialchars($appointment['prescription']) : ''; ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">
                                            <i class="bi bi-clipboard-data me-2"></i>Additional Notes
                                        </label>
                                        <textarea class="form-control" id="notes" name="notes" 
                                                  placeholder="Any additional notes or recommendations for the patient"><?php echo isset($appointment['doctor_notes']) ? htmlspecialchars($appointment['doctor_notes']) : ''; ?></textarea>
                                    </div>
                                    
                                    <div class="text-center">
                                        <button type="submit" name="save_prescription" class="btn btn-primary me-2">
                                            <i class="bi bi-check-circle me-2"></i>Save Prescription
                                        </button>
                                        <a href="doctor_dashboard.php" class="btn btn-outline-secondary">
                                            <i class="bi bi-arrow-left me-2"></i>Cancel
                                        </a>
                                    </div>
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
