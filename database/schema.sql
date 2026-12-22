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

CREATE TABLE IF NOT EXISTS roles (
 code VARCHAR(20) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS role_permissions (
 role_code VARCHAR(20) NOT NULL,
 permission VARCHAR(40) NOT NULL,
 PRIMARY KEY(role_code,permission),
 FOREIGN KEY(role_code) REFERENCES roles(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS employees (
 user_id INT PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 role_code VARCHAR(20) NOT NULL,
 dentist_id INT NULL UNIQUE,
 active TINYINT NOT NULL DEFAULT 1 CHECK(active IN (0,1)),
 session_key CHAR(48) NOT NULL,
 last_login DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(role_code) REFERENCES roles(code),
 FOREIGN KEY(dentist_id) REFERENCES dentists(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attendance (
 employee_id INT NOT NULL,
 work_day DATE NOT NULL,
 status ENUM('Present','Absent','Leave') NOT NULL,
 clock_in TIME NULL,
 clock_out TIME NULL,
 note VARCHAR(250) NOT NULL DEFAULT '',
 recorded_by INT NOT NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(employee_id,work_day),
 INDEX(work_day),
 FOREIGN KEY(employee_id) REFERENCES employees(user_id),
 FOREIGN KEY(recorded_by) REFERENCES users(id),
 CHECK ((status='Present' AND clock_in IS NOT NULL AND (clock_out IS NULL OR clock_out>=clock_in))
     OR (status<>'Present' AND clock_in IS NULL AND clock_out IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_log (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 actor VARCHAR(50) NOT NULL,
 summary VARCHAR(300) NOT NULL,
 occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payroll_terms (
 employee_id INT NOT NULL,
 pay_month DATE NOT NULL,
 salary INT UNSIGNED NOT NULL,
 hours_target SMALLINT UNSIGNED NOT NULL,
 rate SMALLINT UNSIGNED NOT NULL,
 bonus INT UNSIGNED NOT NULL,
 deduction INT UNSIGNED NOT NULL,
 dentist_id INT NULL,
 PRIMARY KEY(employee_id,pay_month),
 UNIQUE(pay_month,dentist_id),
 FOREIGN KEY(employee_id) REFERENCES employees(user_id),
 FOREIGN KEY(dentist_id) REFERENCES dentists(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payslips (
 employee_id INT NOT NULL,
 pay_month DATE NOT NULL,
 expense_id INT NOT NULL UNIQUE,
 worked INT UNSIGNED NOT NULL,
 collections BIGINT UNSIGNED NOT NULL,
 earned INT UNSIGNED NOT NULL,
 commission INT UNSIGNED NOT NULL,
 PRIMARY KEY(employee_id,pay_month),
 FOREIGN KEY(employee_id,pay_month) REFERENCES payroll_terms(employee_id,pay_month),
 FOREIGN KEY(expense_id) REFERENCES expenses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_items (
 id INT AUTO_INCREMENT PRIMARY KEY,
 sku VARCHAR(40) NOT NULL UNIQUE,
 name VARCHAR(100) NOT NULL,
 category VARCHAR(50) NOT NULL,
 unit VARCHAR(30) NOT NULL,
 reorder_level INT UNSIGNED NOT NULL,
 price INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_lots (
 id INT AUTO_INCREMENT PRIMARY KEY,
 item_id INT NOT NULL,
 batch VARCHAR(50) NOT NULL,
 expires DATE NULL,
 cost INT UNSIGNED NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 UNIQUE(item_id,batch),
 FOREIGN KEY(item_id) REFERENCES stock_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sales (
 id INT AUTO_INCREMENT PRIMARY KEY,
 receipt_key CHAR(32) NOT NULL UNIQUE,
 sold_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 method VARCHAR(20) NOT NULL,
 amount INT UNSIGNED NOT NULL,
 cashier INT NOT NULL,
 INDEX(sold_at),
 FOREIGN KEY(cashier) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_moves (
 id INT AUTO_INCREMENT PRIMARY KEY,
 lot_id INT NOT NULL,
 sale_id INT NULL,
 delta INT NOT NULL,
 price INT UNSIGNED NOT NULL,
 reason VARCHAR(150) NOT NULL,
 recorded_by INT NOT NULL,
 moved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(moved_at),
 FOREIGN KEY(lot_id) REFERENCES stock_lots(id),
 FOREIGN KEY(sale_id) REFERENCES sales(id),
 FOREIGN KEY(recorded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pay_rules (
 employee_id INT NOT NULL,
 pay_month DATE NOT NULL,
 overtime_percent SMALLINT UNSIGNED NOT NULL,
 leave_hours TINYINT UNSIGNED NOT NULL,
 leave_limit TINYINT UNSIGNED NOT NULL,
 frozen_days TINYINT UNSIGNED NULL,
 PRIMARY KEY(employee_id,pay_month),
 FOREIGN KEY(employee_id,pay_month) REFERENCES payroll_terms(employee_id,pay_month) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS suppliers (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 phone VARCHAR(40) NOT NULL,
 address VARCHAR(150) NOT NULL,
 active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS purchases (
 id INT AUTO_INCREMENT PRIMARY KEY,
 supplier_id INT NOT NULL,
 invoice VARCHAR(50) NOT NULL,
 received_on DATE NOT NULL,
 due_on DATE NOT NULL,
 total INT UNSIGNED NOT NULL,
 recorded_by INT NOT NULL,
 UNIQUE(supplier_id,invoice),
 INDEX(received_on),
 FOREIGN KEY(supplier_id) REFERENCES suppliers(id),
 FOREIGN KEY(recorded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS purchase_lines (
 lot_id INT PRIMARY KEY,
 purchase_id INT NOT NULL,
 units INT UNSIGNED NOT NULL,
 FOREIGN KEY(lot_id) REFERENCES stock_lots(id),
 FOREIGN KEY(purchase_id) REFERENCES purchases(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS supplier_payments (
 expense_id INT PRIMARY KEY,
 purchase_id INT NOT NULL,
 payment_key CHAR(32) NOT NULL UNIQUE,
 FOREIGN KEY(expense_id) REFERENCES expenses(id),
 FOREIGN KEY(purchase_id) REFERENCES purchases(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pos_returns (
 id INT AUTO_INCREMENT PRIMARY KEY,
 move_id INT NOT NULL,
 units INT UNSIGNED NOT NULL,
 restocked TINYINT NOT NULL,
 reason VARCHAR(150) NOT NULL,
 refunded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 recorded_by INT NOT NULL,
 refund_key CHAR(32) NOT NULL UNIQUE,
 INDEX(refunded_at),
 FOREIGN KEY(move_id) REFERENCES stock_moves(id),
 FOREIGN KEY(recorded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS studio_entries (
 item_id INT PRIMARY KEY,
 model VARCHAR(16) NOT NULL,
 request_key CHAR(32) NOT NULL UNIQUE,
 FOREIGN KEY(item_id) REFERENCES care_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
