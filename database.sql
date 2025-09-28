CREATE DATABASE hospital_db;
USE hospital_db;

-- Patients
CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50),
    email VARCHAR(50) UNIQUE,
    password VARCHAR(255)
);

-- Doctors
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50),
    specialist VARCHAR(50),
    email VARCHAR(50),
    phone VARCHAR(20),
    experience VARCHAR(50),
    fee INT
);

-- Appointments
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT,
    doctor_id INT,
    slot_time DATETIME,
    jitsi_link VARCHAR(255),
    status VARCHAR(20) DEFAULT 'pending',
    prescription TEXT,
    FOREIGN KEY(patient_id) REFERENCES patients(id),
    FOREIGN KEY(doctor_id) REFERENCES doctors(id)
);

-- Sample doctors (11)
INSERT INTO doctors (name,specialist,email,phone,experience,fee) VALUES
('Dr. A Sharma','Cardiologist','asharma@example.com','9000000001','10 years',500),
('Dr. B Mehta','Dermatologist','bmehta@example.com','9000000002','8 years',400),
('Dr. C Joshi','Neurologist','cjoshi@example.com','9000000003','12 years',600),
('Dr. D Reddy','Pediatrician','dreddy@example.com','9000000004','7 years',350),
('Dr. E Kapoor','Gynecologist','ekapoor@example.com','9000000005','9 years',450),
('Dr. F Singh','Orthopedic','fsingh@example.com','9000000006','11 years',550),
('Dr. G Verma','ENT','gverma@example.com','9000000007','6 years',300),
('Dr. H Khan','Psychiatrist','hkhan@example.com','9000000008','10 years',500),
('Dr. I Gupta','General Physician','igupta@example.com','9000000009','15 years',400),
('Dr. J Das','Ophthalmologist','jdas@example.com','9000000010','8 years',450),
('Dr. K Iyer','Urologist','kiyer@example.com','9000000011','12 years',600);


ALTER TABLE doctors ADD COLUMN password VARCHAR(255) DEFAULT '';