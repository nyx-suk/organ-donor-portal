<?php
// Scratch-coded MySQL connection using mysqli (no framework / no ORM).
// Automatically reads EthioDeploy's DATABASE_URL (or DB_* env vars), with local XAMPP fallback.

function env_val($key, $default = "") {
    $val = getenv($key);
    if ($val !== false && $val !== "") return $val;
    if (!empty($_ENV[$key])) return $_ENV[$key];
    if (!empty($_SERVER[$key])) return $_SERVER[$key];
    return $default;
}

$host = env_val("DB_HOST", "localhost");
$port = (int)env_val("DB_PORT", "3306");
$username = env_val("DB_USERNAME", env_val("DB_USER", "root"));
$password = env_val("DB_PASSWORD", env_val("DB_PASS", ""));
$database = env_val("DB_DATABASE", env_val("DB_NAME", "organ_donor_db"));

$databaseUrl = env_val("DATABASE_URL", env_val("MYSQL_URL", ""));
if ($databaseUrl !== "") {
    $parts = parse_url($databaseUrl);
    if ($parts !== false) {
        if (!empty($parts["host"])) $host = $parts["host"];
        if (!empty($parts["port"])) $port = (int)$parts["port"];
        if (isset($parts["user"])) $username = urldecode($parts["user"]);
        if (isset($parts["pass"])) $password = urldecode($parts["pass"]);
        if (!empty($parts["path"])) $database = ltrim($parts["path"], "/");
    }
}

$conn = mysqli_connect($host, $username, $password, $database, $port);
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    die("Database connection failed. Please check your database environment settings.");
}
mysqli_set_charset($conn, "utf8mb4");

// Auto-create tables on first run so no manual SQL import is needed on EthioDeploy.
$check = mysqli_query($conn, "SHOW TABLES LIKE 'donors'");
if ($check && mysqli_num_rows($check) === 0) {
    $schemaQueries = [
        "CREATE TABLE IF NOT EXISTS donors (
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
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS medical_history (
            history_id INT AUTO_INCREMENT PRIMARY KEY,
            donor_id INT NOT NULL,
            condition_name VARCHAR(100) NOT NULL,
            CONSTRAINT fk_history_donor FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE CASCADE
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS organ_preferences (
            preference_id INT AUTO_INCREMENT PRIMARY KEY,
            donor_id INT NOT NULL,
            organ_name VARCHAR(50) NOT NULL,
            CONSTRAINT fk_organ_donor FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE CASCADE
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS documents (
            document_id INT AUTO_INCREMENT PRIMARY KEY,
            donor_id INT NOT NULL,
            stored_filename VARCHAR(255) NOT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_document_donor FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE CASCADE
        ) ENGINE=InnoDB"
    ];
    foreach ($schemaQueries as $query) {
        mysqli_query($conn, $query);
    }
}
?>
