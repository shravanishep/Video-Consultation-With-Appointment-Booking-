-- Create admins table for admin login
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    email VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Insert default admin user
INSERT INTO admins (name, email, password) VALUES ('Admin', 'admin@gmail.com', 'admin123');
-- Create login_logs table for patient login tracking
CREATE TABLE IF NOT EXISTS login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT,
    login_time DATETIME,
    ip_address VARCHAR(45),
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
);
-- Drop old tables if they exist

DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS doctors;

-- Create patients table
CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50),
    email VARCHAR(50) UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255)
);

-- Create doctors table with password column
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50),
    specialist VARCHAR(50),
    email VARCHAR(50),
    phone VARCHAR(20),
    experience VARCHAR(50),
    fee INT,
    password VARCHAR(255)
);

-- Create appointments table
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT,
    doctor_id INT,
    slot_time DATETIME,
    jitsi_link VARCHAR(255),
    status VARCHAR(20) DEFAULT 'pending',
    prescription TEXT,
    paid TINYINT(1) DEFAULT 0,
    FOREIGN KEY(patient_id) REFERENCES patients(id),
    FOREIGN KEY(doctor_id) REFERENCES doctors(id)
);

-- Add paid column to appointments if not exists
-- Add paid column to appointments if not exists (MySQL does not support IF NOT EXISTS for columns)
-- (No need to add paid column, it is created above)

-- Insert realistic doctors (fee 100-300, password is email for demo)
INSERT INTO doctors (name, specialist, email, phone, experience, fee, password) VALUES
('Dr. Priya Mehra', 'Cardiologist', 'priya.mehra@hospital.com', '9001000001', '12 years', 250, 'priya.mehra@hospital.com'),
('Dr. Rohan Singh', 'Dermatologist', 'rohan.singh@hospital.com', '9001000002', '8 years', 180, 'rohan.singh@hospital.com'),
('Dr. Anjali Patel', 'Pediatrician', 'anjali.patel@hospital.com', '9001000003', '10 years', 220, 'anjali.patel@hospital.com'),
('Dr. Vikram Rao', 'Orthopedic', 'vikram.rao@hospital.com', '9001000004', '9 years', 300, 'vikram.rao@hospital.com'),
('Dr. Neha Sharma', 'Gynecologist', 'neha.sharma@hospital.com', '9001000005', '11 years', 200, 'neha.sharma@hospital.com'),
('Dr. Amit Verma', 'ENT', 'amit.verma@hospital.com', '9001000006', '7 years', 150, 'amit.verma@hospital.com'),
('Dr. Sunita Das', 'Psychiatrist', 'sunita.das@hospital.com', '9001000007', '13 years', 270, 'sunita.das@hospital.com'),
('Dr. Karan Gupta', 'General Physician', 'karan.gupta@hospital.com', '9001000008', '6 years', 120, 'karan.gupta@hospital.com'),
('Dr. Meena Iyer', 'Ophthalmologist', 'meena.iyer@hospital.com', '9001000009', '14 years', 160, 'meena.iyer@hospital.com'),
('Dr. Rajesh Nair', 'Urologist', 'rajesh.nair@hospital.com', '9001000010', '10 years', 190, 'rajesh.nair@hospital.com');
