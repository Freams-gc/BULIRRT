<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$page_title = 'View Claim';
$claim_id = (int)($_GET['id'] ?? 0);

if (!$claim_id) {
    header('Location: my_claims.php');
    exit();
}

$conn = getDB();

$claim = getRecord("
    SELECT c.*, f.title as item_title, f.description as item_description,
           f.category, f.photo_url, f.location_found, f.date_found, f.status as found_item_status,
           u.name as claimant_name, u.email as claimant_email, u.phone as claimant_phone,
           r.name as reviewer_name
    FROM claims c
    JOIN found_items f ON c.found_id = f.found_id
    JOIN users u ON c.claimant_id = u.user_id
    LEFT JOIN users r ON c.reviewed_by = r.user_id
    WHERE c.claim_id = ?
", "i", [$claim_id]);

if (!$claim) {
    header('Location: my_claims.php');
    exit();
}

// Check permission
if ($claim['claimant_id'] != $_SESSION['user_id'] && !hasRole(['admin', 'dean', 'chairperson_res', 'chairperson_nonres'])) {
    header('Location: my_claims.php');
    exit();
}

// Handle Confirm Handover — final stage: approved_for_release → returned (Proposal Stage 7)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_handover') {
    $can_handover = ($claim['claimant_id'] == $_SESSION['user_id'] || hasRole(['admin', 'dean']))
                 && $claim['status'] === 'approved'
                 && $claim['found_item_status'] === 'approved_for_release';
    if ($can_handover) {
        // Stage 7: Mark found item as returned
        $s1 = $conn->prepare("UPDATE found_items SET status = 'returned' WHERE found_id = ?");
        $s1->bind_param("i", $claim['found_id']);
        $s1->execute();
        // Also mark linked lost item as returned if exists
        if (!empty($claim['lost_id'])) {
            $s2 = $conn->prepare("UPDATE lost_items SET status = 'returned' WHERE lost_id = ?");
            $s2->bind_param("i", $claim['lost_id']);
            $s2->execute();
        }
        sendNotification($claim['claimant_id'], '✅ Item Returned', "You have confirmed receipt of '{$claim['item_title']}'. This claim is now closed.", 'success');
        logAudit('Confirmed handover - item returned', 'claims', $claim_id);
        header('Location: my_claims.php');
        exit();
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>
        
        <div class="col-md-9 col-lg-10">
            <div class="p-4">
                <div class="form-container">
                    <div class="form-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="mb-0"><i class="fas fa-file-alt"></i> Claim Details</h4>
                                <div class="d-flex align-items-center gap-3 mt-2">
                                    <p class="mb-0 text-white-50 small">Transaction ID: #<?php echo $claim_id; ?></p>
                                    <button class="btn btn-link btn-sm text-white-50 p-0 no-print" onclick="window.print()">
                                        <i class="fas fa-print me-1"></i> Print / PDF
                                    </button>
                                </div>
                            </div>
                            <div class="no-print"><?php echo getStatusBadge($claim['status']); ?></div>
                        </div>

                        <style>
                        @media print {
                            .sidebar, .navbar, .no-print, .btn, .breadcrumb, .card-header i { display: none !important; }
                            .col-md-3, .col-lg-2 { display: none !important; }
                            .col-md-9, .col-lg-10 { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; }
                            .form-container { padding: 0 !important; }
                            .form-card { border: 1px solid #ddd !important; box-shadow: none !important; }
                            .card-header { background: white !important; color: black !important; border-bottom: 2px solid black !important; }
                            .text-white-50 { color: #666 !important; }
                            body { background: white !important; }
                            .p-4 { padding: 0 !important; }
                        }
                        </style>
                        
                        <div class="card-body">
                            <div class="row g-4">
                                <!-- Item Info -->
                                <div class="col-md-6">
                                    <h5 class="fw-bold mb-4 border-bottom pb-2"><i class="fas fa-box text-primary me-2"></i>Item Information</h5>
                                    <div class="d-flex align-items-start mb-4">
                                        <div class="me-4 shadow-sm rounded-4 overflow-hidden" style="width: 120px; height: 120px; flex-shrink: 0;">
                                            <?php if ($claim['photo_url'] && file_exists(__DIR__ . '/../' . $claim['photo_url'])): ?>
                                                <img src="<?php echo SITE_URL . $claim['photo_url']; ?>" class="w-100 h-100 object-fit-cover">
                                            <?php else: ?>
                                                <div class="w-100 h-100 bg-light d-flex align-items-center justify-content-center text-muted opacity-25">
                                                    <i class="fas fa-image fa-2x"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($claim['item_title']); ?></h5>
                                            <span class="badge bg-secondary mb-2"><?php echo $claim['category']; ?></span>
                                            <div class="small text-muted mb-1"><i class="fas fa-map-marker-alt me-2"></i>Found: <?php echo $claim['location_found']; ?></div>
                                            <div class="small text-muted"><i class="fas fa-calendar me-2"></i>Date: <?php echo formatDate($claim['date_found']); ?></div>
                                        </div>
                                    </div>
                                    <div class="bg-light p-3 rounded-3 mb-4">
                                        <strong class="d-block mb-1 small text-muted">Item Description</strong>
                                        <p class="mb-0 small"><?php echo nl2br(htmlspecialchars($claim['item_description'])); ?></p>
                                    </div>
                                </div>
                                
                                <!-- Claimant Info -->
                                <div class="col-md-6 border-start-md">
                                    <h5 class="fw-bold mb-4 border-bottom pb-2"><i class="fas fa-user text-primary me-2"></i>Claimant Information</h5>
                                    <div class="mb-3">
                                        <label class="small text-muted d-block">Full Name</label>
                                        <div class="fw-bold"><?php echo htmlspecialchars($claim['claimant_name']); ?></div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="small text-muted d-block">Email Address</label>
                                        <div class="fw-bold"><?php echo htmlspecialchars($claim['claimant_email']); ?></div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="small text-muted d-block">Phone Number</label>
                                        <div class="fw-bold"><?php echo htmlspecialchars($claim['claimant_phone']); ?></div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="small text-muted d-block">Submission Date</label>
                                        <div class="fw-bold text-primary"><?php echo timeAgo($claim['submitted_date']); ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <hr class="my-4 opacity-10">
                            
                            <!-- Proof Section -->
                            <div class="p-4 bg-primary bg-opacity-5 rounded-4 border border-primary border-opacity-10 mb-4 text-center">
                                <h5 class="fw-bold mb-4"><i class="fas fa-shield-alt text-primary me-2"></i>Proof of Ownership</h5>
                                <div class="text-start mx-auto" style="max-width: 600px;">
                                    <div class="mb-4">
                                        <label class="small text-muted d-block mb-2">Claimant's Description of Proof</label>
                                        <p class="p-3 bg-white rounded-3 shadow-sm mb-0"><?php echo nl2br(htmlspecialchars($claim['proof_description'])); ?></p>
                                    </div>
                                    
                                    <?php if ($claim['proof_image_url'] && file_exists(__DIR__ . '/../' . $claim['proof_image_url'])): ?>
                                        <div class="text-center">
                                            <a href="<?php echo SITE_URL . $claim['proof_image_url']; ?>" target="_blank" class="btn btn-outline-primary shadow-sm rounded-3">
                                                <i class="fas fa-external-link-alt me-2"></i>View Supporting Document
                                            </a>
                                            <div class="mt-3">
                                                <img src="<?php echo SITE_URL . $claim['proof_image_url']; ?>" class="rounded-3 shadow-sm mw-100" style="max-height: 300px;">
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($claim['reviewer_name']): ?>
                                <div class="mt-4 p-3 bg-light rounded-3 shadow-sm border">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3 fs-3 text-info">
                                            <i class="fas fa-clipboard-check"></i>
                                        </div>
                                        <div>
                                            <div class="text-muted small">Reviewed by</div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($claim['reviewer_name']); ?> <span class="text-muted fw-normal mx-2">•</span> <?php echo formatDate($claim['review_date']); ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (hasRole(['chairperson_res', 'chairperson_nonres', 'dean', 'admin']) && $claim['status'] == 'pending'): ?>
                                <div class="mt-5 text-center">
                                    <a href="verify_claim.php?id=<?php echo $claim_id; ?>" class="btn btn-primary px-5 py-3 shadow">
                                        <i class="fas fa-check-circle me-2"></i> Review and Decide
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php
                            // Show Confirm Handover button when claim is approved and item is approved_for_release
                            // Proposal final stage: Approved for Release → Returned
                            $can_confirm = ($claim['claimant_id'] == $_SESSION['user_id'] || hasRole(['admin', 'dean']))
                                        && $claim['status'] === 'approved'
                                        && ($claim['found_item_status'] ?? '') === 'approved_for_release';
                            ?>
                            <?php if ($can_confirm): ?>
                                <div class="mt-4 p-4 bg-success bg-opacity-10 border border-success border-opacity-25 rounded-4 text-center">
                                    <i class="fas fa-hand-holding-heart fa-2x text-success mb-3 d-block"></i>
                                    <h5 class="fw-bold text-success mb-2">Item Approved for Release</h5>
                                    <p class="text-muted mb-4 small">Once you have physically received your item, click below to confirm handover and close this claim.</p>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="confirm_handover">
                                        <button type="submit" class="btn btn-success px-5 py-2 shadow-sm rounded-pill"
                                            onclick="return confirm('Confirm that you have physically received this item?')">
                                            <i class="fas fa-check me-2"></i>Confirm Item Received
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>