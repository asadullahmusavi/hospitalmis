CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS patients (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 phone VARCHAR(16) NOT NULL,
 dob DATE NOT NULL,
 city VARCHAR(80) NOT NULL,
 allergies VARCHAR(250) NOT NULL DEFAULT '',
 registered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 INDEX(phone), INDEX(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dentists (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 specialty VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS services (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 price INT NOT NULL CHECK(price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS appointments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 patient_id INT NOT NULL,
 dentist_id INT NOT NULL,
 service_id INT NOT NULL,
 starts_at DATETIME NOT NULL,
 status ENUM('Booked','Completed','Cancelled') NOT NULL DEFAULT 'Booked',
 active_slot DATETIME GENERATED ALWAYS AS (IF(status='Cancelled',NULL,starts_at)) STORED,
 UNIQUE(dentist_id,active_slot), UNIQUE(patient_id,active_slot),
 INDEX(starts_at),
 FOREIGN KEY(patient_id) REFERENCES patients(id),
 FOREIGN KEY(dentist_id) REFERENCES dentists(id),
 FOREIGN KEY(service_id) REFERENCES services(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS treatments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 appointment_id INT NOT NULL UNIQUE,
 tooth CHAR(2),
 notes TEXT NOT NULL,
 fee INT NOT NULL CHECK(fee >= 0),
 recorded_by INT NOT NULL,
 FOREIGN KEY(appointment_id) REFERENCES appointments(id),
 FOREIGN KEY(recorded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 treatment_id INT NOT NULL,
 amount INT NOT NULL CHECK(amount > 0),
 method ENUM('Cash','Card','Transfer') NOT NULL,
 paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 received_by INT NOT NULL,
 INDEX(paid_at),
 FOREIGN KEY(treatment_id) REFERENCES treatments(id),
 FOREIGN KEY(received_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Additive upgrades for existing XAMPP installations. An intake is the
-- patient's current concern, independent of any completed treatment.
CREATE TABLE IF NOT EXISTS patient_intakes (
 patient_id INT PRIMARY KEY,
 concern VARCHAR(500) NOT NULL DEFAULT '',
 updated_by INT NOT NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(patient_id) REFERENCES patients(id),
 FOREIGN KEY(updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS intake_teeth (
 patient_id INT NOT NULL,
 tooth CHAR(2) NOT NULL,
 PRIMARY KEY(patient_id, tooth),
 CHECK (tooth REGEXP '^([1-4][1-8]|[5-8][1-5])$'),
 FOREIGN KEY(patient_id) REFERENCES patient_intakes(patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS treatment_teeth (
 treatment_id INT NOT NULL,
 tooth CHAR(2) NOT NULL,
 PRIMARY KEY(treatment_id, tooth),
 CHECK (tooth REGEXP '^([1-4][1-8]|[5-8][1-5])$'),
 FOREIGN KEY(treatment_id) REFERENCES treatments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A missing finding row means the original "Review" mark.
CREATE TABLE IF NOT EXISTS tooth_findings (
 patient_id INT NOT NULL,
 tooth CHAR(2) NOT NULL,
 finding ENUM('Decay','Fracture','Missing','Filling','Crown') NOT NULL,
 PRIMARY KEY(patient_id, tooth),
 FOREIGN KEY(patient_id, tooth) REFERENCES intake_teeth(patient_id, tooth) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS care_items (
 id INT AUTO_INCREMENT PRIMARY KEY,
 patient_id INT NOT NULL,
 service_id INT NOT NULL,
 estimate INT NOT NULL CHECK (estimate >= 0),
 due_on DATE NOT NULL,
 notes VARCHAR(500) NOT NULL DEFAULT '',
 created_by INT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 withdrawn_at DATETIME NULL,
 appointment_id INT UNIQUE,
 INDEX(due_on),
 FOREIGN KEY(patient_id) REFERENCES patients(id),
 FOREIGN KEY(service_id) REFERENCES services(id),
 FOREIGN KEY(created_by) REFERENCES users(id),
 FOREIGN KEY(appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS care_teeth (
 item_id INT NOT NULL,
 tooth CHAR(2) NOT NULL,
 PRIMARY KEY(item_id, tooth),
 CHECK (tooth REGEXP '^([1-4][1-8]|[5-8][1-5])$'),
 FOREIGN KEY(item_id) REFERENCES care_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS visit_flow (
 appointment_id INT PRIMARY KEY,
 arrived_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 seated_at DATETIME NULL,
 FOREIGN KEY(appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prescriptions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 patient_id INT NOT NULL,
 dentist_id INT NOT NULL,
 issued_on DATE NOT NULL,
 -- Preserve the identity shown on the original prescription when a patient is edited.
 patient_name VARCHAR(100) NOT NULL,
 birth_date DATE NOT NULL,
 dentist_name VARCHAR(100) NOT NULL,
 notes VARCHAR(1000) NOT NULL,
 created_by INT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 voided_at DATETIME NULL,
 voided_by INT NULL,
 void_reason VARCHAR(250) NULL,
 INDEX(patient_id,issued_on),
 FOREIGN KEY(patient_id) REFERENCES patients(id),
 FOREIGN KEY(dentist_id) REFERENCES dentists(id),
 FOREIGN KEY(created_by) REFERENCES users(id),
 FOREIGN KEY(voided_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prescription_lines (
 prescription_id INT NOT NULL,
 line_no TINYINT UNSIGNED NOT NULL,
 medication VARCHAR(150) NOT NULL,
 dose VARCHAR(100) NOT NULL,
 directions VARCHAR(300) NOT NULL,
 duration VARCHAR(100) NOT NULL,
 PRIMARY KEY(prescription_id,line_no),
 FOREIGN KEY(prescription_id) REFERENCES prescriptions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS patient_xrays (
 id INT AUTO_INCREMENT PRIMARY KEY,
 patient_id INT NOT NULL,
 captured_on DATE NOT NULL,
 image_type VARCHAR(40) NOT NULL,
 notes VARCHAR(1000) NOT NULL,
 mime VARCHAR(20) NOT NULL,
 byte_count INT UNSIGNED NOT NULL,
 uploaded_by INT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 archived_at DATETIME NULL,
 archived_by INT NULL,
 INDEX(patient_id,captured_on),
 FOREIGN KEY(patient_id) REFERENCES patients(id),
 FOREIGN KEY(uploaded_by) REFERENCES users(id),
 FOREIGN KEY(archived_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS xray_teeth (
 xray_id INT NOT NULL,
 tooth CHAR(2) NOT NULL,
 PRIMARY KEY(xray_id, tooth),
 CHECK (tooth REGEXP '^([1-4][1-8]|[5-8][1-5])$'),
 FOREIGN KEY(xray_id) REFERENCES patient_xrays(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Small packets keep original images compatible with local MySQL configurations.
CREATE TABLE IF NOT EXISTS xray_chunks (
 xray_id INT NOT NULL,
 part_no TINYINT UNSIGNED NOT NULL,
 payload MEDIUMBLOB NOT NULL,
 PRIMARY KEY(xray_id,part_no),
 FOREIGN KEY(xray_id) REFERENCES patient_xrays(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS expenses (
 id INT AUTO_INCREMENT PRIMARY KEY,
 spent_on DATE NOT NULL,
 category VARCHAR(60) NOT NULL,
 payee VARCHAR(120) NOT NULL,
 description VARCHAR(300) NOT NULL,
 method ENUM('Cash','Card','Transfer') NOT NULL,
 amount INT NOT NULL CHECK(amount>0),
 recorded_by INT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 voided_at DATETIME NULL,
 voided_by INT NULL,
 void_reason VARCHAR(250) NULL,
 INDEX(spent_on),
 FOREIGN KEY(recorded_by) REFERENCES users(id),
 FOREIGN KEY(voided_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
