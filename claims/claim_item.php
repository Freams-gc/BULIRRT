<?php
require_once '../config.php';
requireLogin();

$error = '';
$success = '';
$found_item = null;
$page_title = 'Claim Item';

if (!isset($_GET['found_id'])) {
    header('Location: ' . SITE_URL . 'search/search.php');
    exit();
}

$found_id = (int)$_GET['found_id'];
$conn = getDB();

// Get found item details
$stmt = $conn->prepare("SELECT f.*, u.name as finder_name FROM found_items f LEFT JOIN users u ON f.user_id = u.user_id WHERE f.found_id = ?");
$stmt->bind_param("i", $found_id);
$stmt->execute();
$found_item = $stmt->get_result()->fetch_assoc();

if (!$found_item) {
    header('Location: ' . SITE_URL . 'search/search.php');
    exit();
}

// Check if item is already claimed or returned
if ($found_item['status'] == 'claimed' || $found_item['status'] == 'returned') {
    $error = 'This item has already been claimed or returned.';
}

// Check if user already has a pending claim on this item
$existing_claim = getRecord("SELECT claim_id FROM claims WHERE found_id = ? AND claimant_id = ? AND status IN ('pending', 'verified', 'approved')", "ii", [$found_id, $_SESSION['user_id']]);
if ($existing_claim) {
    $error = 'You already have a claim submitted for this item.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$error) {
    $proof_description = sanitize($_POST['proof_description']);
    $lost_id = !empty($_POST['lost_id']) ? (int)$_POST['lost_id'] : null;
    
    $proof_image = '';
    if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] == 0) {
        $upload_result = uploadFile($_FILES['proof_image'], UPLOAD_PATH . 'proofs/');
        if ($upload_result['success']) {
            $proof_image = 'uploads/proofs/' . $upload_result['filename'];
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO claims (lost_id, found_id, claimant_id, proof_description, proof_image_url) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiss", $lost_id, $found_id, $_SESSION['user_id'], $proof_description, $proof_image);
    
    if ($stmt->execute()) {
        $claim_id = $conn->insert_id;
        $success = 'Claim submitted for verification. You can track its status in "My Claims".';
        logAudit('Submitted claim', 'claims', $claim_id);
    } else {
        $error = 'Failed to submit claim. Please try again.';
    }
}

// Get user's lost items for matching
$lost_items = getRecords("SELECT lost_id, title FROM lost_items WHERE user_id = ? AND status != 'returned' AND status != 'archived'", "i", [$_SESSION['user_id']]);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* ── Claim Portal Premium ───────────────────────────────────────────────── */
.cp-wrapper { max-width: 1000px; margin: 0 auto; }

.cp-item-info {
    background: #f8f9fa; border-radius: 20px; border: 1px solid #ebedef;
    padding: 24px; margin-bottom: 30px; display: flex; gap: 24px; align-items: center;
}
.cp-item-thumb { width: 120px; height: 120px; border-radius: 16px; object-fit: cover; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
.cp-item-ph    { width: 120px; height: 120px; border-radius: 16px; background: #ebedef; display: flex; align-items: center; justify-content: center; color: #bdc3c7; font-size: 2.5rem; }
.cp-item-details h4 { font-weight: 800; color: #2c3e50; margin-bottom: 6px; }
.cp-item-meta { display: flex; gap: 15px; font-size: 0.85rem; color: #7f8c8d; font-weight: 600; }
.cp-item-meta i { color: #3498db; }

.cp-card {
    background: white; border-radius: 24px; border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 10px 40px rgba(0,0,0,0.05); padding: 40px;
}
.cp-title { font-weight: 800; color: #2c3e50; margin-bottom: 30px; display: flex; align-items: center; gap: 12px; }
.cp-title i { color: #f39c12; }

.cp-label { font-weight: 700; font-size: 0.88rem; color: #34495e; margin-bottom: 10px; display: block; }
.cp-control { border-radius: 12px; border: 2px solid #ebedef; font-weight: 600; transition: all 0.2s; padding: 12px 16px; }
.cp-control:focus { border-color: #3498db; box-shadow: 0 0 0 4px rgba(52,152,219,0.1); }

.cp-file-btn {
    display: block; width: 100%; border: 2px dashed #ebedef; border-radius: 12px;
    padding: 20px; text-align: center; color: #95a5a6; font-weight: 600; cursor: pointer; transition: all 0.2s;
}
.cp-file-btn:hover { background: #f0f4ff; border-color: #3498db; color: #3498db; }

.cp-notice {
    background: #fff9eb; border-radius: 16px; padding: 20px; border: 1px solid #ffeeba;
    display: flex; gap: 15px; margin-bottom: 30px;
}
.cp-notice-icon { color: #f39c12; font-size: 1.5rem; }
.cp-notice-txt h6 { font-weight: 800; color: #856404; margin-bottom: 4px; }
.cp-notice-txt p { font-size: 0.82rem; color: #856404; margin: 0; }

.cp-submit {
    height: 58px; border-radius: 14px; font-weight: 800; font-size: 1rem;
    transition: all 0.3s; background: #3498db; color: white; border: none;
}
.cp-submit:hover { background: #2980b9; transform: translateY(-3px); box-shadow: 0 8px 25px rgba(52,152,219,0.3); }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">

                <div class="cp-wrapper">
                    <a href="../search/view_item.php?type=found&id=<?php echo $found_id; ?>" class="btn btn-link text-decoration-none text-muted mb-3 p-0">
                        <i class="fas fa-arrow-left me-1"></i> Cancel & Back
                    </a>

                    <!-- Alerts -->
                    <?php if ($error): ?>
                        <div class="alert alert-danger rounded-4 p-4 mb-4 border-0 shadow-sm">
                            <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success rounded-4 p-4 mb-4 border-0 shadow-sm d-flex align-items-center gap-3">
                            <i class="fas fa-check-circle fa-2x"></i>
                            <div>
                                <h6 class="fw-bold mb-1">Claim Submitted</h6>
                                <p class="mb-0 small"><?php echo $success; ?></p>
                            </div>
                        </div>
                        <a href="my_claims.php" class="btn btn-primary rounded-pill px-4">Go to My Claims</a>
                    <?php endif; ?>

                    <?php if (!$success && !$error): ?>
                        <!-- Item Summary -->
                        <div class="cp-item-info">
                            <?php if ($found_item['photo_url'] && file_exists(__DIR__ . '/../' . $found_item['photo_url'])): ?>
                                <img src="<?php echo SITE_URL . $found_item['photo_url']; ?>" class="cp-item-thumb">
                            <?php else: ?>
                                <div class="cp-item-ph"><i class="fas fa-image"></i></div>
                            <?php endif; ?>
                            <div class="cp-item-details">
                                <small class="text-uppercase fw-bold text-muted small letter-spacing-1">Claiming Item</small>
                                <h4><?php echo htmlspecialchars($found_item['title']); ?></h4>
                                <div class="cp-item-meta">
                                    <span><i class="fas fa-tag"></i> <?php echo $found_item['category']; ?></span>
                                    <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($found_item['location_found']); ?></span>
                                    <span><i class="fas fa-calendar"></i> <?php echo formatDate($found_item['date_found']); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="cp-card">
                            <h4 class="cp-title"><i class="fas fa-shield-alt"></i> Ownership Verification</h4>
                            
                            <form method="POST" action="" enctype="multipart/form-data">
                                <?php if (count($lost_items) > 0): ?>
                                    <div class="mb-4">
                                        <label class="cp-label">Matching Lost Report (Recommended)</label>
                                        <select class="form-select cp-control" name="lost_id">
                                            <option value="">-- Select a lost item you previously reported --</option>
                                            <?php foreach ($lost_items as $l): ?>
                                                <option value="<?php echo $l['lost_id']; ?>"><?php echo htmlspecialchars($l['title']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text small mt-2">Linking to your existing lost report speeds up approval.</div>
                                    </div>
                                <?php endif; ?>

                                <div class="mb-4">
                                    <label class="cp-label">Proof of Ownership <span class="text-danger">*</span></label>
                                    <textarea class="form-control cp-control" name="proof_description" rows="5" required placeholder="Provide details only the owner would know. For example: serial numbers, specific contents, unique marks, wallpapers, or proof of being at the location..."></textarea>
                                </div>

                                <div class="mb-4">
                                    <label class="cp-label">Upload Evidence (Optional)</label>
                                    <div class="position-relative">
                                        <label for="proof-file" class="cp-file-btn" id="file-label">
                                            <i class="fas fa-file-upload me-2"></i> <span>Click to upload receipt or photo</span>
                                        </label>
                                        <input type="file" id="proof-file" name="proof_image" class="d-none" accept="image/*">
                                    </div>
                                    <div class="form-text small mt-2">A photo of a receipt or you with the item can significantly help.</div>
                                </div>

                                <div class="cp-notice">
                                    <div class="cp-notice-icon"><i class="fas fa-exclamation-circle"></i></div>
                                    <div class="cp-notice-txt">
                                        <h6>Integrity Policy</h6>
                                        <p>By submitting this claim, you affirm that you are the rightful owner of this item. False claims are a violation of the University Code of Conduct and may lead to disciplinary action.</p>
                                    </div>
                                </div>

                                <button type="submit" class="btn cp-submit w-100 shadow">
                                    <i class="fas fa-paper-plane me-2"></i> Submit Verification Request
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('proof-file').addEventListener('change', function() {
    if(this.files && this.files[0]) {
        document.querySelector('#file-label span').textContent = 'Selected: ' + this.files[0].name;
        document.getElementById('file-label').style.borderColor = '#3498db';
        document.getElementById('file-label').style.color = '#3498db';
    }
});
</script>

<?php include '../includes/footer.php'; ?>