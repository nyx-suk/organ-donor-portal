<?php
require_once "db_connect.php";
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) { header("Location: index.php"); exit; }
$stmt = mysqli_prepare($conn, "SELECT * FROM donors WHERE donor_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$donor = mysqli_fetch_assoc($result);
if (!$donor) { http_response_code(404); die("Registration not found."); }
$organs = []; $history = [];
$s = mysqli_prepare($conn, "SELECT organ_name FROM organ_preferences WHERE donor_id = ?");
mysqli_stmt_bind_param($s, "i", $id); mysqli_stmt_execute($s);
$r = mysqli_stmt_get_result($s); while ($row = mysqli_fetch_assoc($r)) $organs[] = $row["organ_name"];
$s = mysqli_prepare($conn, "SELECT condition_name FROM medical_history WHERE donor_id = ?");
mysqli_stmt_bind_param($s, "i", $id); mysqli_stmt_execute($s);
$r = mysqli_stmt_get_result($s); while ($row = mysqli_fetch_assoc($r)) $history[] = $row["condition_name"];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Registration successful | LifeLink</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/style.css" rel="stylesheet"></head>
<body><nav class="navbar navbar-dark lifelink-nav"><div class="container"><a class="navbar-brand fw-bold" href="index.php">♥ LIFELINK</a><a class="btn btn-outline-light btn-sm" href="donors.php">Donor records</a></div></nav>
<div class="container my-5"><div class="success-card mx-auto">
<div class="success-symbol">✓</div><h1 class="h2 fw-bold text-center">Application submitted!</h1><p class="text-secondary text-center">Your registration has been saved in the database.</p>
<div class="confirmation-id">Application ID <b>LL-<?= str_pad($id, 5, "0", STR_PAD_LEFT) ?></b></div>
<h5 class="fw-bold mt-4">Donor details</h5><div class="table-responsive"><table class="table details-table">
<?php
$labels = ["full_name"=>"Full name","dob"=>"Date of birth","gender"=>"Gender","marital_status"=>"Marital status","occupation"=>"Occupation","email"=>"Email","phone"=>"Phone","alt_phone"=>"Alternative phone","address"=>"Address","city"=>"City","state"=>"State","pincode"=>"PIN code","blood_group"=>"Blood group","height_cm"=>"Height (cm)","weight_kg"=>"Weight (kg)","medications"=>"Medications","allergies"=>"Allergies","donation_type"=>"Donation category","emergency_name"=>"Emergency contact","relationship"=>"Relationship","emergency_phone"=>"Emergency phone","family_awareness"=>"Family awareness"];
foreach ($labels as $key=>$label): ?><tr><th><?= h($label) ?></th><td><?= h($donor[$key] ?: "Not provided") ?></td></tr><?php endforeach; ?>
<tr><th>Medical history</th><td><?= h(implode(", ", $history) ?: "Not specified") ?></td></tr><tr><th>Donation preferences</th><td><?= h(implode(", ", $organs)) ?></td></tr>
<tr><th>Supporting document</th><td><?= $donor["document_path"] ? "Uploaded" : "Not provided" ?></td></tr>
</table></div>
<div class="alert alert-info small">This is an academic demonstration confirmation, not an official donor registration, legal donor card or confirmation of medical eligibility.</div>
<div class="d-flex flex-wrap gap-2"><a class="btn btn-lifelink" href="donors.php">View all donor records</a><a class="btn btn-outline-secondary" href="index.php">Register another donor</a><button class="btn btn-outline-secondary" onclick="window.print()">Print details</button></div>
</div></div><footer class="footer py-4 text-center"><b>♥ LIFELINK</b><p class="small mb-0">Academic Project Demo</p></footer></body></html>