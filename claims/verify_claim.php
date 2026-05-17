<?php
require_once __DIR__ . '/../config.php';
requireRole(['chairperson_res', 'chairperson_nonres', 'dean', 'admin']);

$page_title = 'Verify Claim';
$claim_id = (int)($_GET['id'] ?? 0);

if (!$claim_id) {
    header('Location: ../admin/pending_reviews.php');
    exit();
}

$conn = getDB();

// Determine which statuses this role can review
$is_dean_or_admin = hasRole(['dean', 'admin']);

// Dean/Admin can review escalated OR pending; Chairpersons only review pending
$allowed_statuses = $is_dean_or_admin ? "('pending', 'escalated')" : "('pending')";

$claim = getRecord("
    SELECT c.*, f.title as item_title, f.description as item_description,
           f.found_id, f.user_id as finder_id, f.photo_url, f.is_high_value,
           u.name as claimant_name, u.email as claimant_email, u.phone as claimant_phone,
           u.residence_type as claimant_residence
    FROM claims c
    JOIN found_items f ON c.found_id = f.found_id
    JOIN users u ON c.claimant_id = u.user_id
    WHERE c.claim_id = ? AND c.status IN $allowed_statuses
", "i", [$claim_id]);

if (!$claim) {
    header('Location: ../admin/pending_reviews.php');
    exit();
}

// Get escalation info if this is an escalated claim
$escalation = null;
if ($claim['status'] === 'escalated') {
    $escalation = getRecord("
        SELECT e.*, u.name as escalated_by_name
        FROM escalations e
        JOIN users u ON e.escalated_by = u.user_id
        WHERE e.claim_id = ? AND e.status = 'pending_dean'
        ORDER BY e.escalation_date DESC LIMIT 1
    ", "i", [$claim_id]);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $decision = $_POST['decision'] ?? '';
    
    if ($action == 'approve') {
        $approver_label = $is_dean_or_admin ? 'Dean/Admin' : 'Chairperson';
        $message = "Your claim has been approved by the $approver_label! Please contact the finder to arrange pickup.";
        
        // Update claim status
        $stmt = $conn->prepare("UPDATE claims SET status = 'approved', reviewed_by = ?, review_date = NOW() WHERE claim_id = ?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $claim_id);
        $stmt->execute();
        
        // Update found item status to approved_for_release (proposal Stage 6)
        $stmt2 = $conn->prepare("UPDATE found_items SET status = 'approved_for_release' WHERE found_id = ?");
        $stmt2->bind_param("i", $claim['found_id']);
        $stmt2->execute();
        
        // If there was a lost_id linked, mark it approved_for_release too
        if (!empty($claim['lost_id'])) {
            $stmt3 = $conn->prepare("UPDATE lost_items SET status = 'approved_for_release' WHERE lost_id = ?");
            $stmt3->bind_param("i", $claim['lost_id']);
            $stmt3->execute();
        }
        
        // If this was an escalated claim, resolve the escalation record
        if ($claim['status'] === 'escalated') {
            $stmt4 = $conn->prepare("UPDATE escalations SET status = 'resolved', final_decision = 'approved', resolution_date = NOW() WHERE claim_id = ? AND status = 'pending_dean'");
            $stmt4->bind_param("i", $claim_id);
            $stmt4->execute();
        }
        
        // Notify claimant
        sendNotification($claim['claimant_id'], 'Claim Approved ✅', $message, 'success');
        // Notify finder
        sendNotification($claim['finder_id'], 'Item Claimed', "Your found item '{$claim['item_title']}' has been approved for return. Please arrange handover.", 'info');
        
        $success = "Claim approved successfully!";
        logAudit('Approved claim', 'claims', $claim_id);
        
    } elseif ($action == 'reject') {
        $reason_text = sanitize($decision);
        $message = "Your claim was rejected. Reason: $reason_text";
        
        $stmt = $conn->prepare("UPDATE claims SET status = 'rejected', reviewed_by = ?, review_date = NOW() WHERE claim_id = ?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $claim_id);
        $stmt->execute();
        
        // If this was an escalated claim, resolve the escalation record
        if ($claim['status'] === 'escalated') {
            $stmt2 = $conn->prepare("UPDATE escalations SET status = 'resolved', final_decision = 'rejected', resolution_date = NOW() WHERE claim_id = ? AND status = 'pending_dean'");
            $stmt2->bind_param("i", $claim_id);
            $stmt2->execute();
        }
        
        sendNotification($claim['claimant_id'], 'Claim Rejected ❌', $message, 'danger');
        
        $success = "Claim rejected successfully!";
        logAudit('Rejected claim', 'claims', $claim_id);
        
    } elseif ($action == 'escalate' && !$is_dean_or_admin) {
        // Only Chairpersons can escalate; Deans are the final decision makers
        $reason = sanitize($_POST['reason']);
        
        $stmt = $conn->prepare("UPDATE claims SET status = 'escalated', reviewed_by = ?, review_date = NOW() WHERE claim_id = ?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $claim_id);
        $stmt->execute();
        
        // Create escalation record — find dean to assign to
        $first_dean = getRecord("SELECT user_id FROM users WHERE role = 'dean' LIMIT 1");
        $dean_id = $first_dean['user_id'] ?? null;
        
        $stmt2 = $conn->prepare("INSERT INTO escalations (claim_id, escalated_by, escalated_to, reason, status) VALUES (?, ?, ?, ?, 'pending_dean')");
        $stmt2->bind_param("iiis", $claim_id, $_SESSION['user_id'], $dean_id, $reason);
        $stmt2->execute();
        
        // Notify all Deans
        $deans = getRecords("SELECT user_id FROM users WHERE role = 'dean'");
        foreach ($deans as $dean) {
            sendNotification($dean['user_id'], '⚠️ Claim Escalated', "Claim #$claim_id requires your final decision. Reason: $reason", 'warning');
        }
        
        $success = "Claim escalated to Dean of Students successfully!";
        logAudit('Escalated claim to Dean', 'claims', $claim_id);
    }
    
    // Refresh claim data
    $claim = getRecord("
        SELECT c.*, f.title as item_title, f.description as item_description,
               f.found_id, f.user_id as finder_id,
               u.name as claimant_name, u.email as claimant_email, u.phone as claimant_phone
        FROM claims c
        JOIN found_items f ON c.found_id = f.found_id
        JOIN users u ON c.claimant_id = u.user_id
        WHERE c.claim_id = ?
    ", "i", [$claim_id]);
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
                        <div class="card-header">
                            <h4 class="mb-0"><i class="fas fa-check-shield"></i> Verify Claim #<?php echo $claim_id; ?></h4>
                            <p class="mb-0 mt-2 text-white-50">Review the evidence and make a final decision</p>
                        </div>
                        
                        <div class="card-body">
                            <?php if (isset($success)): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($claim['status'] == 'pending' || $claim['status'] == 'escalated'): ?>
                                <div class="row g-4 mb-4">
                                    <!-- Comparison View -->
                                    <div class="col-md-6">
                                        <div class="p-4 bg-light rounded-4 h-100 shadow-sm border">
                                            <h5 class="fw-bold mb-4 border-bottom pb-2"><i class="fas fa-box text-primary me-2"></i>Original Item Details</h5>
                                            <div class="text-center mb-4">
                                                <?php if ($claim['photo_url'] && file_exists(__DIR__ . '/../' . $claim['photo_url'])): ?>
                                                    <img src="<?php echo SITE_URL . $claim['photo_url']; ?>" class="img-fluid rounded-3 shadow-sm border" style="max-height: 250px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-white rounded-3 d-flex align-items-center justify-content-center border" style="height: 200px;">
                                                        <i class="fas fa-image fa-3x text-muted opacity-25"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mb-2">
                                                <small class="text-muted d-block uppercase fs-xs fw-bold">Item Title</small>
                                                <div class="fw-bold"><?php echo htmlspecialchars($claim['item_title']); ?></div>
                                            </div>
                                            <div>
                                                <small class="text-muted d-block uppercase fs-xs fw-bold">Description</small>
                                                <p class="small mb-0"><?php echo nl2br(htmlspecialchars($claim['item_description'])); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="p-4 bg-primary bg-opacity-5 rounded-4 h-100 shadow-sm border border-primary border-opacity-10">
                                            <h5 class="fw-bold mb-4 border-bottom pb-2"><i class="fas fa-user-check text-primary me-2"></i>Claimant & Evidence</h5>
                                            <div class="mb-4">
                                                <div class="d-flex align-items-center mb-2">
                                                    <div class="bg-primary text-white p-2 rounded-circle me-3" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                                        <i class="fas fa-user"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($claim['claimant_name']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($claim['claimant_email']); ?></small>
                                                    </div>
                                                </div>
                                                <div class="small text-muted"><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($claim['claimant_phone']); ?></div>
                                            </div>
                                            
                                            <div class="mb-4">
                                                <small class="text-muted d-block mb-2 fw-bold">CLAIMANT'S PROOF DESCRIPTION</small>
                                                <div class="bg-white p-3 rounded-3 shadow-sm small border-start border-primary border-3">
                                                    <?php echo nl2br(htmlspecialchars($claim['proof_description'])); ?>
                                                </div>
                                            </div>
                                            
                                            <?php if ($claim['proof_image_url'] && file_exists(__DIR__ . '/../' . $claim['proof_image_url'])): ?>
                                                <div>
                                                    <small class="text-muted d-block mb-2 fw-bold">SUPPORTING DOCUMENT</small>
                                                    <div class="text-center bg-white p-2 rounded-3 border">
                                                        <img src="<?php echo SITE_URL . $claim['proof_image_url']; ?>" class="img-fluid rounded shadow-sm" style="max-height: 150px;">
                                                        <div class="mt-2">
                                                            <a href="<?php echo SITE_URL . $claim['proof_image_url']; ?>" target="_blank" class="btn btn-sm btn-link text-decoration-none">
                                                                <i class="fas fa-search-plus me-1"></i>Enlarge Document
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <hr class="my-5 opacity-10">
                                
                                <!-- Decision Form -->
                                <div class="p-4 bg-white rounded-4 shadow-sm border">
                                    <?php 
                                    $authority_label = $is_dean_or_admin ? "Dean / Administrator Final Decision" : "Chairperson Decision";
                                    $authority_icon  = $is_dean_or_admin ? "fa-gavel" : "fa-check-shield";
                                    $is_escalated    = ($claim['status'] === 'escalated');
                                    ?>
                                    <h5 class="fw-bold mb-4 text-center"><i class="fas <?php echo $authority_icon; ?> text-primary me-2"></i><?php echo $authority_label; ?></h5>
                                    
                                    <?php if ($is_escalated && $escalation): ?>
                                    <div class="alert alert-warning mb-4">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Escalated by <?php echo htmlspecialchars($escalation['escalated_by_name']); ?></strong><br>
                                        <span class="small">Reason: <?php echo htmlspecialchars($escalation['reason']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <form method="POST" action="" id="verifyForm">
                                        <div class="row justify-content-center">
                                            <div class="col-lg-8">
                                                <div class="mb-4">
                                                    <label class="form-label fw-bold d-block text-center mb-4">Select your decision:</label>
                                                    <div class="row g-3">
                                                        <div class="col-md-<?php echo $is_dean_or_admin ? '6' : '4'; ?>">
                                                            <input type="radio" class="btn-check" name="action" id="approve" value="approve" required>
                                                            <label class="btn btn-outline-success w-100 py-3 rounded-3" for="approve">
                                                                <i class="fas fa-check-circle d-block fs-3 mb-2"></i>
                                                                <?php echo $is_dean_or_admin ? 'Final Approval' : 'Approve Claim'; ?>
                                                            </label>
                                                        </div>
                                                        <div class="col-md-<?php echo $is_dean_or_admin ? '6' : '4'; ?>">
                                                            <input type="radio" class="btn-check" name="action" id="reject" value="reject">
                                                            <label class="btn btn-outline-danger w-100 py-3 rounded-3" for="reject">
                                                                <i class="fas fa-times-circle d-block fs-3 mb-2"></i>
                                                                <?php echo $is_dean_or_admin ? 'Final Rejection' : 'Reject Claim'; ?>
                                                            </label>
                                                        </div>
                                                        <?php if (!$is_dean_or_admin): ?>
                                                        <div class="col-md-4">
                                                            <input type="radio" class="btn-check" name="action" id="escalate" value="escalate">
                                                            <label class="btn btn-outline-warning w-100 py-3 rounded-3" for="escalate">
                                                                <i class="fas fa-exclamation-triangle d-block fs-3 mb-2"></i>
                                                                Escalate to Dean
                                                            </label>
                                                        </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                
                                                <div id="rejectReasonDiv" style="display: none;" class="mb-4 animate__animated animate__fadeIn">
                                                    <label class="form-label fw-bold">Rejection Reason *</label>
                                                    <textarea class="form-control" name="decision" rows="3" placeholder="Provide a clear explanation for the claimant..."></textarea>
                                                </div>
                                                
                                                <?php if (!$is_dean_or_admin): ?>
                                                <div id="escalateReasonDiv" style="display: none;" class="mb-4 animate__animated animate__fadeIn">
                                                    <label class="form-label fw-bold">Reason for Escalation *</label>
                                                    <textarea class="form-control" name="reason" rows="3" placeholder="Why does this claim require the Dean's attention?"></textarea>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <div class="d-flex gap-3 mt-4">
                                                    <button type="submit" class="btn btn-primary flex-grow-1 py-3 shadow-sm rounded-3 fw-bold">
                                                        <?php echo $is_dean_or_admin ? '<i class="fas fa-gavel me-2"></i>Submit Final Decision' : '<i class="fas fa-paper-plane me-2"></i>Submit Decision'; ?>
                                                    </button>
                                                    <a href="../admin/pending_reviews.php" class="btn btn-light px-4 py-3 border rounded-3 text-muted">
                                                        Cancel
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <div class="bg-info bg-opacity-10 p-5 rounded-circle d-inline-block mb-4" style="width: 150px; height: 150px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-check-double fa-4x text-info"></i>
                                    </div>
                                    <h4>Claim Already Processed</h4>
                                    <p class="text-muted mb-4">This claim has already been reviewed. Current status is <strong><?php echo ucwords($claim['status']); ?></strong>.</p>
                                    <a href="../admin/pending_reviews.php" class="btn btn-primary px-5 py-3 shadow">
                                        Back to Pending Reviews
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('input[name="action"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const rejectDiv = document.getElementById('rejectReasonDiv');
        const escalateDiv = document.getElementById('escalateReasonDiv');
        
        if (this.value === 'reject') {
            rejectDiv.style.display = 'block';
            escalateDiv.style.display = 'none';
        } else if (this.value === 'escalate') {
            rejectDiv.style.display = 'none';
            escalateDiv.style.display = 'block';
        } else {
            rejectDiv.style.display = 'none';
            escalateDiv.style.display = 'none';
        }
    });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>