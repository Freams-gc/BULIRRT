<?php
require_once '../config.php';
requireLogin();

$page_title = 'My Claims';
$page_scripts = ['claims'];

$conn = getDB();
$claims = getRecords("SELECT c.*, f.title as item_title, f.category, f.photo_url, 
                     u.name as reviewer_name, l.title as lost_title
                     FROM claims c 
                     JOIN found_items f ON c.found_id = f.found_id 
                     LEFT JOIN lost_items l ON c.lost_id = l.lost_id
                     LEFT JOIN users u ON c.reviewed_by = u.user_id 
                     WHERE c.claimant_id = ? 
                     ORDER BY c.submitted_date DESC", 
                     "i", [$_SESSION['user_id']]);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* ── My Claims Premium ──────────────────────────────────────────────────── */
.cl-card {
    background: white; border-radius: 18px; border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 4px 12px rgba(0,0,0,0.03); padding: 20px;
    display: flex; gap: 20px; align-items: center; margin-bottom: 15px;
    transition: all 0.2s ease; text-decoration: none; color: inherit;
}
.cl-card:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(0,0,0,0.08); }

.cl-thumb { width: 70px; height: 70px; border-radius: 14px; object-fit: cover; flex-shrink: 0; }
.cl-thumb-ph { 
    width: 70px; height: 70px; border-radius: 14px; background: #f8f9fa;
    display: flex; align-items: center; justify-content: center; color: #bdc3c7; font-size: 1.5rem;
}

.cl-info { flex: 1; min-width: 0; }
.cl-title { font-weight: 700; font-size: 1.05rem; color: #2c3e50; margin-bottom: 2px; }
.cl-meta  { display: flex; flex-wrap: wrap; gap: 12px; font-size: 0.78rem; color: #95a5a6; }
.cl-meta span { display: flex; align-items: center; gap: 6px; }

.cl-status-section { text-align: right; flex-shrink: 0; }
.cl-reviewer { font-size: 0.72rem; color: #bdc3c7; margin-top: 4px; font-style: italic; }

.cl-empty { text-align: center; padding: 80px 20px; color: #bdc3c7; }
.cl-empty i { font-size: 4rem; margin-bottom: 20px; color: #f0f0f0; }

/* Status specific borders */
.cl-card.pending                    { border-left: 4px solid #f39c12; }
.cl-card.under_review               { border-left: 4px solid #3498db; }
.cl-card.verified                   { border-left: 4px solid #3498db; }
.cl-card.claim_verification_required{ border-left: 4px solid #f39c12; }
.cl-card.approved_for_release       { border-left: 4px solid #27ae60; }
.cl-card.approved                   { border-left: 4px solid #2ecc71; }
.cl-card.rejected                   { border-left: 4px solid #e74c3c; }
.cl-card.escalated                  { border-left: 4px solid #e74c3c; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1"><i class="fas fa-file-invoice me-2 text-primary"></i>My Claims</h2>
                        <p class="text-muted mb-0 small">Track the status of your ownership verification requests.</p>
                    </div>
                </div>

                <?php if (count($claims) > 0): ?>
                    <?php foreach ($claims as $claim): ?>
                        <a href="view_claim.php?id=<?php echo $claim['claim_id']; ?>" class="cl-card <?php echo $claim['status']; ?>">
                            <?php if ($claim['photo_url'] && file_exists(__DIR__ . '/../' . $claim['photo_url'])): ?>
                                <img src="<?php echo SITE_URL . $claim['photo_url']; ?>" class="cl-thumb" alt="Item">
                            <?php else: ?>
                                <div class="cl-thumb-ph"><i class="fas fa-image"></i></div>
                            <?php endif; ?>

                            <div class="cl-info">
                                <div class="cl-title"><?php echo htmlspecialchars($claim['item_title']); ?></div>
                                <div class="cl-meta">
                                    <span><i class="fas fa-folder"></i> <?php echo $claim['category']; ?></span>
                                    <span><i class="fas fa-clock"></i> Submitted <?php echo timeAgo($claim['submitted_date']); ?></span>
                                    <?php if ($claim['lost_title']): ?>
                                        <span class="text-primary"><i class="fas fa-link"></i> Linked: <?php echo htmlspecialchars($claim['lost_title']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($claim['proof_description']): ?>
                                    <div class="small text-muted mt-2 text-truncate" style="max-width: 500px;">
                                        "<?php echo htmlspecialchars(substr($claim['proof_description'], 0, 80)); ?>..."
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="cl-status-section">
                                <?php echo getStatusBadge($claim['status']); ?>
                                <?php if ($claim['reviewer_name']): ?>
                                    <div class="cl-reviewer">Approved by <?php echo htmlspecialchars($claim['reviewer_name']); ?></div>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="cl-empty">
                        <i class="fas fa-file-alt"></i>
                        <h5>No claims yet</h5>
                        <p class="small text-muted mb-4">You haven't claimed any items yet. Browse the found items pool to see if your belongings were recovered.</p>
                        <a href="../search/search.php" class="btn btn-primary rounded-pill px-4">Browse Found Items</a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>