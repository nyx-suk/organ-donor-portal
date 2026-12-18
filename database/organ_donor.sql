CREATE TABLE IF NOT EXISTS donors (
    donor_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    dob DATE NOT NULL,
    gender VARCHAR(30) NOT NULL,
    marital_status VARCHAR(30),
    occupation VARCHAR(50),
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    alt_phone VARCHAR(20),
    address TEXT NOT NULL,
    city VARCHAR(80) NOT NULL,
    state VARCHAR(80) NOT NULL,
    pincode VARCHAR(10) NOT NULL,
    blood_group VARCHAR(5) NOT NULL,
    height_cm INT NULL,
    weight_kg DECIMAL(6,2) NULL,
    medications TEXT,
    allergies TEXT,
    donation_type VARCHAR(30) NOT NULL DEFAULT 'Both',
    emergency_name VARCHAR(100) NOT NULL,
    relationship VARCHAR(40) NOT NULL,
    emergency_phone VARCHAR(20) NOT NULL,
    family_awareness VARCHAR(40),
    document_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medical_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    condition_name VARCHAR(100) NOT NULL,
    CONSTRAINT fk_history_donor FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS organ_preferences (
    preference_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    organ_name VARCHAR(50) NOT NULL,
    CONSTRAINT fk_organ_donor FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS documents (
    document_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_document_donor FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE CASCADE
) ENGINE=InnoDB;
