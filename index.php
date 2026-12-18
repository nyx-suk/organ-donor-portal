<?php
session_start();
require_once "db_connect.php";

$errors = [];
$old = [
    "full_name" => "", "dob" => "", "gender" => "", "marital_status" => "",
    "occupation" => "", "email" => "", "phone" => "", "alt_phone" => "",
    "address" => "", "city" => "", "state" => "", "pincode" => "",
    "blood_group" => "", "height_cm" => "", "weight_kg" => "",
    "medical_history" => [], "medications" => "", "allergies" => "",
    "donation_type" => "Both", "organs" => [], "emergency_name" => "",
    "relationship" => "", "emergency_phone" => "", "family_awareness" => ""
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach ($old as $key => $value) {
        if ($key === "medical_history" || $key === "organs") {
            $old[$key] = isset($_POST[$key]) && is_array($_POST[$key]) ? $_POST[$key] : [];
        } else {
            $old[$key] = trim($_POST[$key] ?? "");
        }
    }

    $required = [
        "full_name" => "Full name", "dob" => "Date of birth", "gender" => "Gender",
        "email" => "Email", "phone" => "Mobile number", "address" => "Address",
        "city" => "City", "state" => "State", "pincode" => "PIN code",
        "blood_group" => "Blood group", "emergency_name" => "Emergency contact name",
        "relationship" => "Relationship", "emergency_phone" => "Emergency contact number"
    ];
    foreach ($required as $field => $label) {
        if ($old[$field] === "") $errors[] = "$label is required.";
    }

    if ($old["email"] !== "" && !filter_var($old["email"], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if ($old["phone"] !== "" && !preg_match('/^[0-9+\-\s]{10,15}$/', $old["phone"])) {
        $errors[] = "Please enter a valid mobile number.";
    }
    if ($old["emergency_phone"] !== "" && !preg_match('/^[0-9+\-\s]{10,15}$/', $old["emergency_phone"])) {
        $errors[] = "Please enter a valid emergency contact number.";
    }
    if ($old["dob"] !== "" && strtotime($old["dob"]) > time()) {
        $errors[] = "Date of birth cannot be in the future.";
    }
    if (empty($old["organs"])) $errors[] = "Please select at least one organ or tissue preference.";
    if (!isset($_POST["consent"])) $errors[] = "You must accept the declaration before submitting.";

    $allowedHistory = ["Diabetes", "High blood pressure", "Heart disease", "Kidney disease", "Liver disease", "Cancer history", "Asthma / respiratory condition", "None of the above"];
    $old["medical_history"] = array_values(array_intersect($old["medical_history"], $allowedHistory));
    if (in_array("None of the above", $old["medical_history"]) && count($old["medical_history"]) > 1) {
        $errors[] = "'None of the above' cannot be selected with another medical condition.";
    }

    $allowedOrgans = ["Kidneys", "Liver", "Heart", "Lungs", "Eyes", "Pancreas", "Corneas", "Skin"];
    $old["organs"] = array_values(array_intersect($old["organs"], $allowedOrgans));

    // Optional document upload. Store only a validated file; never trust the client filename.
    $uploadedFile = null;
    if (isset($_FILES["supporting_document"]) && $_FILES["supporting_document"]["error"] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES["supporting_document"];
        if ($file["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "There was a problem uploading the document.";
        } elseif ($file["size"] > 3 * 1024 * 1024) {
            $errors[] = "Document must be 3 MB or smaller.";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file["tmp_name"]);
            $allowedTypes = ["application/pdf" => "pdf", "image/jpeg" => "jpg", "image/png" => "png"];
            if (!isset($allowedTypes[$mime])) {
                $errors[] = "Only PDF, JPG and PNG files are allowed.";
            } else {
                $uploadedFile = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mime];
            }
        }
    }

    if (empty($errors)) {
        $sql = "INSERT INTO donors
        (full_name, dob, gender, marital_status, occupation, email, phone, alt_phone, address, city, state, pincode,
         blood_group, height_cm, weight_kg, medications, allergies, donation_type,
         emergency_name, relationship, emergency_phone, family_awareness, document_path)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        $heightCm = ($old["height_cm"] === "") ? null : $old["height_cm"];
        $weightKg = ($old["weight_kg"] === "") ? null : $old["weight_kg"];
        mysqli_stmt_bind_param(
            $stmt, "sssssssssssssssssssssss",
            $old["full_name"], $old["dob"], $old["gender"], $old["marital_status"], $old["occupation"],
            $old["email"], $old["phone"], $old["alt_phone"], $old["address"], $old["city"], $old["state"],
            $old["pincode"], $old["blood_group"], $heightCm, $weightKg, $old["medications"],
            $old["allergies"], $old["donation_type"], $old["emergency_name"], $old["relationship"],
            $old["emergency_phone"], $old["family_awareness"], $uploadedFile
        );
        // Use string binding for optional numeric values too; MySQL converts valid numeric strings.
        if (mysqli_stmt_execute($stmt)) {
            $donorId = mysqli_insert_id($conn);
            if ($uploadedFile !== null) {
                if (!is_dir("uploads")) mkdir("uploads", 0755, true);
                if (move_uploaded_file($_FILES["supporting_document"]["tmp_name"], "uploads/" . $uploadedFile)) {
                    $docStmt = mysqli_prepare($conn, "INSERT INTO documents (donor_id, stored_filename) VALUES (?, ?)");
                    mysqli_stmt_bind_param($docStmt, "is", $donorId, $uploadedFile);
                    mysqli_stmt_execute($docStmt);
                } else {
                    // Keep registration but report upload issue through session.
                    $_SESSION["upload_notice"] = "Registration saved, but the document could not be moved. Please upload it again if required.";
                }
            }

            $historyStmt = mysqli_prepare($conn, "INSERT INTO medical_history (donor_id, condition_name) VALUES (?, ?)");
            foreach ($old["medical_history"] as $condition) {
                mysqli_stmt_bind_param($historyStmt, "is", $donorId, $condition);
                mysqli_stmt_execute($historyStmt);
            }

            $organStmt = mysqli_prepare($conn, "INSERT INTO organ_preferences (donor_id, organ_name) VALUES (?, ?)");
            foreach ($old["organs"] as $organ) {
                mysqli_stmt_bind_param($organStmt, "is", $donorId, $organ);
                mysqli_stmt_execute($organStmt);
            }

            header("Location: success.php?id=" . $donorId);
            exit;
        } else {
            error_log("Donor insert failed: " . mysqli_stmt_error($stmt));
            $errors[] = "Could not save registration. Please try again.";
        }
    }
}
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }
function selected($old, $key, $value) { return (($old[$key] ?? "") === $value) ? "selected" : ""; }
function checkedArray($old, $key, $value) { return in_array($value, $old[$key] ?? []) ? "checked" : ""; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>LifeLink | Organ Donor Registration</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark lifelink-nav">
  <div class="container"><a class="navbar-brand fw-bold" href="index.php"><span class="brand-mark">♥</span> LIFELINK</a>
    <div class="ms-auto d-flex gap-2"><a class="btn btn-outline-light btn-sm" href="donors.php">View Donor Records</a></div>
  </div>
</nav>
<header class="hero-section">
  <div class="container py-5">
    <div class="row align-items-center g-4">
      <div class="col-lg-8"><span class="eyebrow">ORGAN DONOR REGISTRATION PORTAL</span>
        <h1 class="display-5 fw-bold mt-3">Be someone's <span>second chance.</span></h1>
        <p class="lead mb-0">Register your donation preferences and help create a future filled with hope.</p>
      </div>
      <div class="col-lg-4 text-lg-end"><div class="hero-icon">♡</div><div class="small mt-2">One choice. Many lives. Endless hope.</div></div>
    </div>
  </div>
</header>
<main class="container my-5">
  <div class="row g-4">
    <aside class="col-lg-4">
      <div class="info-card sticky-lg-top">
        <h5 class="fw-bold">Your registration journey</h5>
        <p class="text-secondary small">Complete the form with accurate information. Fields marked * are required.</p>
        <div class="journey-item"><span>01</span><div><b>Personal details</b><small>Identity and basic information</small></div></div>
        <div class="journey-item"><span>02</span><div><b>Contact information</b><small>How we can reach you</small></div></div>
        <div class="journey-item"><span>03</span><div><b>Medical profile</b><small>Health background</small></div></div>
        <div class="journey-item"><span>04</span><div><b>Donation preferences</b><small>Organs and tissues</small></div></div>
        <div class="journey-item"><span>05</span><div><b>Emergency contact</b><small>Trusted person details</small></div></div>
        <div class="journey-item"><span>06</span><div><b>Declaration</b><small>Review and submit</small></div></div>
        <hr><div class="d-flex gap-2"><span class="trust-icon">✓</span><p class="small mb-0">Your information should be accessed only by authorized personnel. This academic demo is not an official donor registry.</p></div>
      </div>
    </aside>
    <section class="col-lg-8">
      <div class="form-card">
        <div class="d-flex justify-content-between align-items-start mb-4"><div><span class="eyebrow">APPLICATION FORM</span><h2 class="h3 fw-bold mt-2">Donor registration</h2><p class="text-secondary small mb-0">Please provide your details below.</p></div><span class="badge rounded-pill text-bg-success px-3 py-2">Secure form</span></div>
        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger"><strong>Please correct the following:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form id="donorForm" method="POST" action="index.php" enctype="multipart/form-data" novalidate>
          <div class="section-heading"><span>01</span><div><h5>Personal information</h5><small>Tell us who you are.</small></div></div>
          <div class="row g-3">
            <div class="col-md-8"><label class="form-label">Full legal name *</label><input class="form-control" name="full_name" required maxlength="100" value="<?= h($old["full_name"]) ?>" placeholder="Enter your full name"></div>
            <div class="col-md-4"><label class="form-label">Date of birth *</label><input type="date" class="form-control" name="dob" required max="<?= date('Y-m-d') ?>" value="<?= h($old["dob"]) ?>"></div>
            <div class="col-md-6"><label class="form-label">Gender *</label><select class="form-select" name="gender" required><option value="">Choose...</option><?php foreach (["Female","Male","Other","Prefer not to say"] as $v): ?><option <?= selected($old,"gender",$v) ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Marital status</label><select class="form-select" name="marital_status"><option value="">Choose...</option><?php foreach (["Single","Married","Other"] as $v): ?><option <?= selected($old,"marital_status",$v) ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Occupation</label><select class="form-select" name="occupation"><option value="">Choose...</option><?php foreach (["Student","Employed","Self-employed","Homemaker","Unemployed","Other"] as $v): ?><option <?= selected($old,"occupation",$v) ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
          </div>

          <div class="section-heading mt-5"><span>02</span><div><h5>Contact information</h5><small>Where can we reach you?</small></div></div>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Email address *</label><input type="email" class="form-control" name="email" required value="<?= h($old["email"]) ?>" placeholder="name@example.com"></div>
            <div class="col-md-6"><label class="form-label">Mobile number *</label><input class="form-control" name="phone" required pattern="[0-9+\-\s]{10,15}" value="<?= h($old["phone"]) ?>" placeholder="10-digit number"></div>
            <div class="col-md-6"><label class="form-label">Alternative contact</label><input class="form-control" name="alt_phone" value="<?= h($old["alt_phone"]) ?>" placeholder="Optional"></div>
            <div class="col-12"><label class="form-label">Residential address *</label><textarea class="form-control" name="address" rows="2" required><?= h($old["address"]) ?></textarea></div>
            <div class="col-md-4"><label class="form-label">City *</label><input class="form-control" name="city" required value="<?= h($old["city"]) ?>"></div>
            <div class="col-md-4"><label class="form-label">State *</label><input class="form-control" name="state" required value="<?= h($old["state"]) ?>"></div>
            <div class="col-md-4"><label class="form-label">PIN code *</label><input class="form-control" name="pincode" required pattern="[0-9]{6}" maxlength="6" value="<?= h($old["pincode"]) ?>"></div>
          </div>

          <div class="section-heading mt-5"><span>03</span><div><h5>Medical profile</h5><small>Preliminary health information.</small></div></div>
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Blood group *</label><select class="form-select" name="blood_group" required><option value="">Choose...</option><?php foreach (["A+","A-","B+","B-","AB+","AB-","O+","O-"] as $v): ?><option <?= selected($old,"blood_group",$v) ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label">Height (cm)</label><input type="number" min="30" max="250" class="form-control" name="height_cm" value="<?= h($old["height_cm"]) ?>"></div>
            <div class="col-md-4"><label class="form-label">Weight (kg)</label><input type="number" min="2" max="400" class="form-control" name="weight_kg" value="<?= h($old["weight_kg"]) ?>"></div>
            <div class="col-12"><label class="form-label d-block">Medical history (select all that apply)</label><div class="check-grid"><?php foreach (["Diabetes","High blood pressure","Heart disease","Kidney disease","Liver disease","Cancer history","Asthma / respiratory condition","None of the above"] as $v): ?><label class="check-option"><input type="checkbox" name="medical_history[]" value="<?= h($v) ?>" <?= checkedArray($old,"medical_history",$v) ?>> <span><?= h($v) ?></span></label><?php endforeach; ?></div></div>
            <div class="col-md-6"><label class="form-label">Current medications</label><textarea class="form-control" name="medications" rows="2" placeholder="If applicable"><?= h($old["medications"]) ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Known allergies</label><textarea class="form-control" name="allergies" rows="2" placeholder="If applicable"><?= h($old["allergies"]) ?></textarea></div>
          </div>
          <div class="alert alert-info small mt-3 mb-0">Medical details are collected for this academic demonstration only. Donor eligibility must be assessed by authorized medical professionals.</div>

          <div class="section-heading mt-5"><span>04</span><div><h5>Donation preferences</h5><small>Select the organs or tissues you wish to express interest in donating.</small></div></div>
          <div class="mb-3"><label class="form-label">Donation category</label><select class="form-select" name="donation_type"><?php foreach (["Both","Organ donation","Tissue donation"] as $v): ?><option <?= selected($old,"donation_type",$v) ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
          <div class="check-grid organ-grid"><?php foreach (["Kidneys","Liver","Heart","Lungs","Eyes","Pancreas","Corneas","Skin"] as $v): ?><label class="organ-option"><input type="checkbox" name="organs[]" value="<?= h($v) ?>" <?= checkedArray($old,"organs",$v) ?>><span class="organ-heart">♡</span><b><?= h($v) ?></b></label><?php endforeach; ?></div>

          <div class="section-heading mt-5"><span>05</span><div><h5>Emergency contact</h5><small>Provide details of a trusted person.</small></div></div>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Contact person's name *</label><input class="form-control" name="emergency_name" required value="<?= h($old["emergency_name"]) ?>"></div>
            <div class="col-md-6"><label class="form-label">Relationship *</label><select class="form-select" name="relationship" required><option value="">Choose...</option><?php foreach (["Father","Mother","Brother","Sister","Spouse","Guardian","Friend","Other"] as $v): ?><option <?= selected($old,"relationship",$v) ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Emergency phone *</label><input class="form-control" name="emergency_phone" required value="<?= h($old["emergency_phone"]) ?>"></div>
            <div class="col-md-6"><label class="form-label">Family awareness</label><select class="form-select" name="family_awareness"><?php foreach (["Informed","Planning to discuss","Not yet discussed"] as $v): ?><option <?= selected($old,"family_awareness",$v) ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
          </div>

          <div class="section-heading mt-5"><span>06</span><div><h5>Supporting document & declaration</h5><small>Final step before submission.</small></div></div>
          <div class="upload-box mb-4"><label class="form-label fw-semibold">Upload supporting document (optional)</label><input type="file" class="form-control" name="supporting_document" id="supporting_document" accept=".pdf,.jpg,.jpeg,.png"><div class="form-text">PDF, JPG or PNG. Maximum 3 MB.</div><div id="fileName" class="small text-success mt-2"></div></div>
          <div class="form-check declaration-box mb-4"><input class="form-check-input" type="checkbox" name="consent" id="consent" required><label class="form-check-label small" for="consent">I confirm that the information provided is accurate and understand that this form records my stated preferences for this academic demonstration. I understand this is not an official donor registration or legal donor card.</label></div>
          <button type="submit" class="btn btn-lifelink btn-lg w-100">Submit donor application <span class="ms-2">→</span></button>
          <p class="text-center text-secondary small mt-3 mb-0">Please review your information before submitting.</p>
        </form>
      </div>
    </section>
  </div>
</main>
<footer class="footer py-4"><div class="container text-center"><b>♥ LIFELINK</b><p class="small mb-0 mt-1">One choice. Many lives. Endless hope. · Academic Project Demo</p></div></footer>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/validation.js"></script>
</body></html>