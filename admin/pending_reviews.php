<?php
require_once __DIR__ . '/../config.php';
requireRole(['chairperson_res', 'chairperson_nonres', 'dean', 'admin']);

$page_title = 'Pending Reviews';
$page_scripts = ['admin'];

$conn = getDB();

// Get jurisdictional filter
$jurisdiction_filter = "";
if (hasRole('chairperson_res')) {
    $jurisdiction_filter = " AND u.residence_type = 'resident'";
} elseif (hasRole('chairperson_nonres')) {
    $jurisdiction_filter = " AND u.residence_type = 'non_resident'";
}

// Get pending claims
$pending_claims = getRecords("
    SELECT c.*, f.title as item_title, f.category, f.location_found, f.photo_url,
           COALESCE(u.name, '[Deleted User]') as claimant_name,
           COALESCE(u.email, 'N/A') as claimant_email,
           COALESCE(u.residence_type, 'unknown') as claimant_residence
    FROM claims c
    JOIN found_items f   ON c.found_id = f.found_id
    LEFT JOIN users u    ON c.claimant_id = u.user_id
    WHERE c.status = 'pending' $jurisdiction_filter
    ORDER BY c.submitted_date ASC
");

// Get escalated claims (for Dean)
$escalated_claims = [];
if (hasRole(['dean', 'admin'])) {
    $escalated_claims = getRecords("
        SELECT c.*, f.title as item_title, f.category, f.location_found, f.photo_url,
               COALESCE(u.name, '[Deleted User]') as claimant_name,
               COALESCE(u.email, 'N/A') as claimant_email,
               e.reason as escalation_reason, e.escalated_by
        FROM claims c
        JOIN found_items f    ON c.found_id = f.found_id
        LEFT JOIN users u     ON c.claimant_id = u.user_id
        JOIN escalations e    ON c.claim_id = e.claim_id
        WHERE c.status = 'escalated' AND e.status = 'pending_dean'
        ORDER BY e.escalation_date ASC
    ");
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
                <h2 class="mb-4"><i class="fas fa-clock"></i> Pending Reviews</h2>
                
                <?php if (hasRole(['dean', 'admin']) && count($escalated_claims) > 0): ?>
                    <h4 class="mt-4 mb-3 text-danger">Escalated Claims (Requires Dean's Attention)</h4>
                    <?php foreach($escalated_claims as $claim): ?>
                        <div class="claim-item escalated">
                            <div class="row align-items-center">
                                <div class="col-md-2 text-center">
                                    <?php if ($claim['photo_url'] && file_exists(__DIR__ . '/../' . $claim['photo_url'])): ?>
                                        <img src="<?php echo SITE_URL . $claim['photo_url']; ?>" class="item-thumbnail" alt="Item photo">
                                    <?php else: ?>
                                        <div class="item-thumbnail-placeholder mx-auto">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-5">
                                    <h5 class="mb-2"><?php echo htmlspecialchars($claim['item_title']); ?></h5>
                                    <div class="text-muted small mb-2">
                                        <i class="fas fa-tag"></i> <?php echo $claim['category']; ?>
                                        <span class="mx-2">•</span>
                                        <i class="fas fa-map-marker-alt"></i> <?php echo $claim['location_found']; ?>
                                    </div>
                                    <div>
                                        <strong>Claimant:</strong> <?php echo htmlspecialchars($claim['claimant_name']); ?>
                                        <br>
                                        <strong>Escalation Reason:</strong> <?php echo htmlspecialchars($claim['escalation_reason']); ?>
                                    </div>
                                </div>
                                <div class="col-md-5 text-end">
                                    <?php echo getStatusBadge($claim['status']); ?>
                                    <div class="mt-2">
                                        <a href="../claims/verify_claim.php?id=<?php echo $claim['claim_id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-gavel"></i> Review as Dean
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <h4 class="mt-4 mb-3">Pending Claims for Review</h4>
                <?php if (count($pending_claims) > 0): ?>
                    <?php foreach($pending_claims as $claim): ?>
                        <div class="claim-item">
                            <div class="row align-items-center">
                                <div class="col-md-2 text-center">
                                    <?php if ($claim['photo_url'] && file_exists(__DIR__ . '/../' . $claim['photo_url'])): ?>
                                        <img src="<?php echo SITE_URL . $claim['photo_url']; ?>" class="item-thumbnail" alt="Item photo">
                                    <?php else: ?>
                                        <div class="item-thumbnail-placeholder mx-auto">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-5">
                                    <h5 class="mb-2"><?php echo htmlspecialchars($claim['item_title']); ?></h5>
                                    <div class="text-muted small mb-2">
                                        <i class="fas fa-tag"></i> <?php echo $claim['category']; ?>
                                        <span class="mx-2">•</span>
                                        <i class="fas fa-map-marker-alt"></i> <?php echo $claim['location_found']; ?>
                                    </div>
                                    <div>
                                        <strong>Claimant:</strong> <?php echo htmlspecialchars($claim['claimant_name']); ?>
                                        <br>
                                        <strong>Submitted:</strong> <?php echo timeAgo($claim['submitted_date']); ?>
                                    </div>
                                </div>
                                <div class="col-md-5 text-end">
                                    <?php echo getStatusBadge($claim['status']); ?>
                                    <div class="mt-2">
                                        <a href="../claims/view_claim.php?id=<?php echo $claim['claim_id']; ?>" class="btn btn-info btn-sm">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                        <a href="../claims/verify_claim.php?id=<?php echo $claim['claim_id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-check-circle"></i> Review
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No pending claims to review.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>