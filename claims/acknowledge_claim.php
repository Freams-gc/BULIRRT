<?php
/**
 * acknowledge_claim.php
 * Allows the Dean of Students to acknowledge a pending claim.
 * Acknowledging signals to the claimant that the Dean has received
 * the claim and will make a formal decision shortly.
 *
 * Access: Dean only  |  Method: POST
 */
require_once __DIR__ . '/../config.php';
requireRole(['dean', 'admin']);

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . 'dashboard/dean_dashboard.php');
    exit();
}

$claim_id = (int)($_POST['claim_id'] ?? 0);
$redirect  = $_POST['redirect'] ?? SITE_URL . 'dashboard/dean_dashboard.php';

if (!$claim_id) {
    $_SESSION['flash_error'] = 'Invalid claim ID.';
    header('Location: ' . $redirect);
    exit();
}

$conn = getDB();

// Make sure the claim exists and is still pending
$claim = getRecord(
    "SELECT c.*, u.name AS claimant_name, u.user_id AS claimant_id
     FROM claims c
     JOIN users u ON c.claimant_id = u.user_id
     WHERE c.claim_id = ? AND c.status = 'pending'",
    'i', [$claim_id]
);

if (!$claim) {
    $_SESSION['flash_error'] = 'Claim not found or already processed.';
    header('Location: ' . $redirect);
    exit();
}

// ── Update claim status to acknowledged ──────────────────────────────────────
$stmt = $conn->prepare(
    "UPDATE claims SET status = 'acknowledged', reviewed_by = ?, review_date = NOW()
     WHERE claim_id = ? AND status = 'pending'"
);
$stmt->bind_param('ii', $_SESSION['user_id'], $claim_id);
$stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();

if ($affected > 0) {
    // Notify the claimant
    sendNotification(
        $claim['claimant_id'],
        '📋 Claim Acknowledged',
        "The Dean of Students has acknowledged your claim #$claim_id for \"{$claim['item_title']}\" and will make a formal decision soon.",
        'info'
    );

    logAudit('Acknowledged claim', 'claims', $claim_id, 'pending', 'acknowledged');
    $_SESSION['flash_success'] = "Claim #{$claim_id} acknowledged successfully. The claimant has been notified.";
} else {
    $_SESSION['flash_error'] = 'Could not acknowledge the claim. It may have already been processed.';
}

header('Location: ' . $redirect);
exit();
