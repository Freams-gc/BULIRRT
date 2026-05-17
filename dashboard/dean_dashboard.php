<?php
require_once '../config.php';
requireRole(['dean']);

$page_title = 'Dean of Students Dashboard';
$page_scripts = ['admin'];

$conn = getDB();
$user = getUser();

// ── Stats ────────────────────────────────────────────────────────────────────
$stats = [
    'total_claims'     => getRecord("SELECT COUNT(*) as c FROM claims")['c'],
    'pending_claims'   => getRecord("SELECT COUNT(*) as c FROM claims WHERE status = 'pending'")['c'],
    'escalated_claims' => getRecord("SELECT COUNT(*) as c FROM claims c JOIN escalations e ON c.claim_id = e.claim_id WHERE c.status = 'escalated' AND e.status = 'pending_dean'")['c'],
    'acknowledged'     => getRecord("SELECT COUNT(*) as c FROM claims WHERE status = 'acknowledged'")['c'],
    'resolved'         => getRecord("SELECT COUNT(*) as c FROM claims WHERE status IN ('approved','rejected')")['c']
];

// ── Escalated claims awaiting Dean ───────────────────────────────────────────
$escalated = getRecords("
    SELECT c.*, f.title AS item_title, f.category, f.location_found, f.photo_url,
           COALESCE(u.name, '[Deleted User]') AS claimant_name,
           COALESCE(u.email, 'N/A') AS claimant_email,
           COALESCE(u.residence_type, 'unknown') AS residence_type,
           e.reason AS escalation_reason, e.escalation_date,
           COALESCE(eu.name, '[Deleted User]') AS escalated_by_name
    FROM claims c
    JOIN found_items f   ON c.found_id = f.found_id
    LEFT JOIN users u    ON c.claimant_id = u.user_id
    JOIN escalations e   ON c.claim_id = e.claim_id
    LEFT JOIN users eu   ON e.escalated_by = eu.user_id
    WHERE c.status = 'escalated' AND e.status = 'pending_dean'
    ORDER BY e.escalation_date ASC
");

// ── Regular pending claims ───────
$pending = getRecords("
    SELECT c.*, f.title AS item_title, f.category, f.location_found, f.photo_url,
           COALESCE(u.name, '[Deleted User]') AS claimant_name,
           COALESCE(u.email, 'N/A') AS claimant_email,
           COALESCE(u.residence_type, 'unknown') AS residence_type
    FROM claims c
    JOIN found_items f  ON c.found_id = f.found_id
    LEFT JOIN users u   ON c.claimant_id = u.user_id
    WHERE c.status IN ('pending', 'acknowledged')
    ORDER BY c.submitted_date ASC
");

// ── Recent audit log ─────────────────────────────────────────────────────────
$recent_logs = getRecords("
    SELECT al.*, u.name as actor_name
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.user_id
    ORDER BY al.timestamp DESC LIMIT 8
");

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">

                <!-- Hero -->
                <div class="dashboard-hero">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                        <div>
                            <h2><i class="fas fa-user-tie me-2"></i>Dean of Students Panel</h2>
                            <p class="subtitle mb-0">Welcome, <?php echo htmlspecialchars($user['name']); ?> — manage escalated claims and acknowledge new submissions.</p>
                        </div>
                        <div class="text-end text-white-50 small">
                            <?php echo date('l, F j, Y'); ?>
                        </div>
                    </div>
                </div>

                <!-- Stat pills -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-4 col-lg-2">
                        <div class="stat-pill pill-danger">
                            <div class="icon-wrap"><i class="fas fa-exclamation-triangle"></i></div>
                            <div>
                                <div class="num"><?php echo $stats['escalated_claims']; ?></div>
                                <div class="lbl">Escalated</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2">
                        <div class="stat-pill pill-warning">
                            <div class="icon-wrap"><i class="fas fa-clock"></i></div>
                            <div>
                                <div class="num"><?php echo $stats['pending_claims']; ?></div>
                                <div class="lbl">Pending</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2">
                        <div class="stat-pill pill-info">
                            <div class="icon-wrap"><i class="fas fa-thumbs-up"></i></div>
                            <div>
                                <div class="num"><?php echo $stats['acknowledged']; ?></div>
                                <div class="lbl">Acknowledged</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2">
                        <div class="stat-pill pill-success">
                            <div class="icon-wrap"><i class="fas fa-check-double"></i></div>
                            <div>
                                <div class="num"><?php echo $stats['resolved']; ?></div>
                                <div class="lbl">Resolved</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2">
                        <div class="stat-pill pill-secondary">
                            <div class="icon-wrap"><i class="fas fa-file-alt"></i></div>
                            <div>
                                <div class="num"><?php echo $stats['total_claims']; ?></div>
                                <div class="lbl">Total Claims</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2">
                        <a href="<?php echo SITE_URL; ?>admin/pending_reviews.php" class="stat-pill pill-info text-decoration-none">
                            <div class="icon-wrap"><i class="fas fa-tasks"></i></div>
                            <div>
                                <div class="num" style="font-size:1rem; padding-top:4px;">Reviews</div>
                                <div class="lbl">Go to Queue</div>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Left column: Escalated + Pending -->
                    <div class="col-lg-8">

                        <!-- Escalated claims -->
                        <div class="card shadow-sm mb-4 border-0 rounded-4">
                            <div class="card-body p-4">
                                <div class="section-hdr">
                                    <h5><i class="fas fa-fire text-danger me-2"></i>Escalated Claims — Awaiting Your Decision</h5>
                                    <span class="badge bg-danger rounded-pill"><?php echo count($escalated); ?></span>
                                </div>

                                <?php if (count($escalated) > 0): ?>
                                    <?php foreach ($escalated as $c): ?>
                                        <div class="item-row claim-row escalated-row">
                                            <?php if ($c['photo_url'] && file_exists(__DIR__ . '/../' . $c['photo_url'])): ?>
                                                <img src="<?php echo SITE_URL . $c['photo_url']; ?>" class="item-row-thumb" alt="Item">
                                            <?php else: ?>
                                                <div class="item-row-ph"><i class="fas fa-image fa-lg"></i></div>
                                            <?php endif; ?>
                                            <div class="item-row-info">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($c['item_title']); ?></h6>
                                                <div class="item-row-meta">
                                                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($c['claimant_name']); ?>
                                                    &nbsp;·&nbsp;
                                                    <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($c['category']); ?>
                                                    &nbsp;·&nbsp;
                                                    <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($c['escalation_date'])); ?>
                                                </div>
                                                <div class="escalation-reason">
                                                    <i class="fas fa-exclamation-circle me-1"></i>
                                                    <strong>Escalated by <?php echo htmlspecialchars($c['escalated_by_name']); ?>:</strong>
                                                    <?php echo htmlspecialchars($c['escalation_reason']); ?>
                                                </div>
                                            </div>
                                            <div class="d-flex flex-column gap-2 flex-shrink-0">
                                                <?php echo getStatusBadge($c['status']); ?>
                                                <a href="<?php echo SITE_URL; ?>claims/verify_claim.php?id=<?php echo $c['claim_id']; ?>"
                                                   class="btn btn-danger btn-sm rounded-3 shadow-sm">
                                                    <i class="fas fa-gavel me-1"></i>Decide
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                                        <p class="mb-0">No escalated claims at this time.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Pending / acknowledged claims -->
                        <div class="card shadow-sm border-0 rounded-4">
                            <div class="card-body p-4">
                                <div class="section-hdr">
                                    <h5><i class="fas fa-inbox text-warning me-2"></i>All Pending Claims — Acknowledge & Review</h5>
                                    <a href="<?php echo SITE_URL; ?>admin/pending_reviews.php" class="btn btn-outline-secondary btn-sm rounded-3">
                                        <i class="fas fa-list me-1"></i>Full Queue
                                    </a>
                                </div>

                                <?php if (count($pending) > 0): ?>
                                    <?php foreach ($pending as $c): ?>
                                        <div class="item-row claim-row <?php echo $c['status'] === 'acknowledged' ? 'acknowledged-row' : 'pending-row'; ?>">
                                            <?php if ($c['photo_url'] && file_exists(__DIR__ . '/../' . $c['photo_url'])): ?>
                                                <img src="<?php echo SITE_URL . $c['photo_url']; ?>" class="item-row-thumb" alt="Item">
                                            <?php else: ?>
                                                <div class="item-row-ph"><i class="fas fa-image fa-lg"></i></div>
                                            <?php endif; ?>
                                            <div class="item-row-info">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($c['item_title']); ?></h6>
                                                <div class="item-row-meta">
                                                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($c['claimant_name']); ?>
                                                    &nbsp;·&nbsp;
                                                    <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($c['category']); ?>
                                                    &nbsp;·&nbsp;
                                                    <i class="fas fa-home me-1"></i><?php echo ucfirst(str_replace('_', '-', $c['residence_type'])); ?>
                                                    &nbsp;·&nbsp;
                                                    <i class="fas fa-calendar me-1"></i><?php echo timeAgo($c['submitted_date']); ?>
                                                </div>
                                            </div>
                                            <div class="d-flex flex-column gap-2 flex-shrink-0 align-items-end">
                                                <?php echo getStatusBadge($c['status']); ?>
                                                <div class="d-flex gap-2">
                                                    <?php if ($c['status'] === 'pending'): ?>
                                                        <form method="POST" action="<?php echo SITE_URL; ?>claims/acknowledge_claim.php" style="display:inline;">
                                                            <input type="hidden" name="claim_id" value="<?php echo $c['claim_id']; ?>">
                                                            <button type="submit" class="btn btn-info btn-sm rounded-3" title="Acknowledge">
                                                                <i class="fas fa-thumbs-up me-1"></i>Ack.
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <a href="<?php echo SITE_URL; ?>claims/verify_claim.php?id=<?php echo $c['claim_id']; ?>"
                                                       class="btn btn-primary btn-sm rounded-3">
                                                        <i class="fas fa-check-shield me-1"></i>Review
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2"></i>
                                        <p class="mb-0">No pending claims in the queue.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>

                    <!-- Right column: Quick actions + Activity -->
                    <div class="col-lg-4">

                        <!-- Quick actions -->
                        <div class="card shadow-sm border-0 rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-3"><i class="fas fa-bolt text-warning me-2"></i>Quick Actions</h5>
                                <div class="d-grid gap-2">
                                    <a href="<?php echo SITE_URL; ?>admin/pending_reviews.php" class="btn btn-primary rounded-3">
                                        <i class="fas fa-tasks me-2"></i>Review Queue
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>claims/escalated_claims.php" class="btn btn-danger rounded-3">
                                        <i class="fas fa-exclamation-triangle me-2"></i>Escalated Claims
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>admin/manage_users.php" class="btn btn-outline-secondary rounded-3">
                                        <i class="fas fa-users me-2"></i>Manage Users
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>admin/view_audit_logs.php" class="btn btn-outline-secondary rounded-3">
                                        <i class="fas fa-history me-2"></i>Audit Logs
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>reports/generate_report.php" class="btn btn-outline-secondary rounded-3">
                                        <i class="fas fa-chart-pie me-2"></i>Analytics & Reports
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Recent activity -->
                        <div class="card shadow-sm border-0 rounded-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-3"><i class="fas fa-history text-info me-2"></i>Recent Activity</h5>
                                <?php foreach ($recent_logs as $log): ?>
                                    <div class="log-item">
                                        <div class="log-dot mt-1"></div>
                                        <div>
                                            <div class="small fw-semibold"><?php echo htmlspecialchars($log['action']); ?></div>
                                            <div class="small text-muted">
                                                <?php echo htmlspecialchars($log['actor_name'] ?? 'System'); ?>
                                                · <?php echo timeAgo($log['timestamp']); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    </div>
                </div><!-- /row -->

            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
