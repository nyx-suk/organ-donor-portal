<?php
require_once "db_connect.php";
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }
$sql = "SELECT d.donor_id, d.full_name, d.email, d.phone, d.city, d.blood_group, d.donation_type, d.created_at,
GROUP_CONCAT(op.organ_name ORDER BY op.organ_name SEPARATOR ', ') AS organs
FROM donors d LEFT JOIN organ_preferences op ON d.donor_id = op.donor_id
GROUP BY d.donor_id ORDER BY d.created_at DESC";
$result = mysqli_query($conn, $sql);
$count = mysqli_num_rows($result);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Donor records | LifeLink</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/style.css" rel="stylesheet"></head>
<body><nav class="navbar navbar-dark lifelink-nav"><div class="container"><a class="navbar-brand fw-bold" href="index.php">♥ LIFELINK</a><a class="btn btn-outline-light btn-sm" href="index.php">New registration</a></div></nav>
<main class="container my-5"><div class="d-flex flex-wrap justify-content-between align-items-center mb-4"><div><span class="eyebrow">DATABASE RETRIEVAL</span><h1 class="h2 fw-bold mt-2">Registered donors</h1><p class="text-secondary mb-0">Records fetched directly from the MySQL database.</p></div><div class="stat-pill"><b><?= $count ?></b><span> registrations</span></div></div>
<div class="form-card"><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>ID</th><th>Donor</th><th>Contact</th><th>Location</th><th>Blood group</th><th>Donation</th><th>Preferences</th><th>Registered</th></tr></thead><tbody>
<?php if ($count): while ($row = mysqli_fetch_assoc($result)): ?><tr><td>#<?= (int)$row["donor_id"] ?></td><td><b><?= h($row["full_name"]) ?></b></td><td><small><?= h($row["email"]) ?><br><?= h($row["phone"]) ?></small></td><td><?= h($row["city"]) ?></td><td><span class="blood-badge"><?= h($row["blood_group"]) ?></span></td><td><?= h($row["donation_type"]) ?></td><td><small><?= h($row["organs"] ?: "—") ?></small></td><td><small><?= h($row["created_at"]) ?></small></td></tr><?php endwhile; else: ?><tr><td colspan="8" class="text-center py-5 text-secondary">No registrations yet. Submit the registration form to see records here.</td></tr><?php endif; ?>
</tbody></table></div></div><p class="small text-secondary mt-3">For demonstration purposes only. Restrict access to this page and protect donor information before any real deployment.</p></main></body></html>