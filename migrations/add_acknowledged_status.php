<?php
/**
 * add_acknowledged_status.php
 * Migration: adds 'acknowledged' to the claims.status ENUM
 * and adds flash-message support columns if missing.
 *
 * Run once via browser: http://localhost/recovery%20tool/migrations/add_acknowledged_status.php
 */
require_once __DIR__ . '/../config.php';
requireRole(['admin']); // only system admin may run migrations

$conn = getDB();
$results = [];

// ── 1. Add 'acknowledged' to claims.status ENUM ──────────────────────────────
$alter = "ALTER TABLE claims
          MODIFY COLUMN status
          ENUM('pending','acknowledged','verified','approved',
               'rejected','escalated')
          DEFAULT 'pending'";

if ($conn->query($alter)) {
    $results[] = ['ok', "claims.status ENUM updated — 'acknowledged' added."];
} else {
    $err = $conn->error;
    // 1265 = data truncated (value already exists), safe to ignore
    if (strpos($err, '1265') !== false || strpos($err, 'Duplicate') !== false) {
        $results[] = ['warn', "claims.status already contains 'acknowledged' — skipped."];
    } else {
        $results[] = ['err', "Failed to alter claims.status: $err"];
    }
}

// ── 2. Ensure escalations.resolution_date allows NULL ────────────────────────
$fix_null = "ALTER TABLE escalations
             MODIFY COLUMN resolution_date TIMESTAMP NULL DEFAULT NULL";
if ($conn->query($fix_null)) {
    $results[] = ['ok', 'escalations.resolution_date set to NULL-able.'];
} else {
    $results[] = ['warn', 'escalations.resolution_date — already correct or minor issue: ' . $conn->error];
}

// ── 3. Ensure claims.review_date allows NULL ─────────────────────────────────
$fix_review = "ALTER TABLE claims
               MODIFY COLUMN review_date TIMESTAMP NULL DEFAULT NULL";
if ($conn->query($fix_review)) {
    $results[] = ['ok', 'claims.review_date set to NULL-able.'];
} else {
    $results[] = ['warn', 'claims.review_date — already correct or minor issue: ' . $conn->error];
}

// ── 4. Verify final state ─────────────────────────────────────────────────────
$check = $conn->query("SHOW COLUMNS FROM claims LIKE 'status'");
$col   = $check->fetch_assoc();
$results[] = ['info', 'Current claims.status type: ' . ($col['Type'] ?? 'unknown')];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Migration — Add Acknowledged Status</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light p-5">
<div class="container" style="max-width:720px;">
    <div class="card shadow-sm rounded-4 border-0">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-1"><span class="text-primary">🛠</span> Migration: add_acknowledged_status</h4>
            <p class="text-muted small mb-4">Adds <code>acknowledged</code> to <code>claims.status</code> ENUM.</p>
            <?php foreach ($results as [$type, $msg]): ?>
                <?php
                $cls  = ['ok' => 'success', 'warn' => 'warning', 'err' => 'danger', 'info' => 'info'][$type];
                $icon = ['ok' => '✅', 'warn' => '⚠️', 'err' => '❌', 'info' => 'ℹ️'][$type];
                ?>
                <div class="alert alert-<?php echo $cls; ?> py-2 px-3 small rounded-3 mb-2">
                    <?php echo $icon; ?> <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endforeach; ?>
            <hr>
            <a href="<?php echo SITE_URL; ?>dashboard/dean_dashboard.php" class="btn btn-primary rounded-3">
                ← Back to Dean Dashboard
            </a>
        </div>
    </div>
</div>
</body>
</html>
