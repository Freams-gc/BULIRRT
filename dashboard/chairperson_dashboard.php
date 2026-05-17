<?php
require_once '../config.php';
requireRole(['chairperson_res', 'chairperson_nonres']);

$user = getUser();
$role = $_SESSION['user_role'];
$is_resident_cp = ($role === 'chairperson_res');
$jurisdiction_label = $is_resident_cp ? 'Residents' : 'Non-Residents';
$residence_type = $is_resident_cp ? 'resident' : 'non_resident';

$page_title = "Chairperson Dashboard - $jurisdiction_label";
$page_scripts = ['admin'];

$conn = getDB();

// ── Jurisdictional Stats ─────────────────────────────────────────────────────
$jurisdiction_filter = " WHERE u.residence_type = '$residence_type'";

$total_claims_query    = "SELECT COUNT(*) as c FROM claims c LEFT JOIN users u ON c.claimant_id = u.user_id $jurisdiction_filter";
$pending_claims_query  = "SELECT COUNT(*) as c FROM claims c LEFT JOIN users u ON c.claimant_id = u.user_id $jurisdiction_filter AND c.status = 'pending'";
$resolved_claims_query = "SELECT COUNT(*) as c FROM claims c LEFT JOIN users u ON c.claimant_id = u.user_id $jurisdiction_filter AND c.status IN ('approved', 'rejected')";
$escalated_claims_query= "SELECT COUNT(*) as c FROM claims c LEFT JOIN users u ON c.claimant_id = u.user_id $jurisdiction_filter AND c.status = 'escalated'";

$total_claims     = $conn->query($total_claims_query)->fetch_assoc()['c'];
$pending_claims   = $conn->query($pending_claims_query)->fetch_assoc()['c'];
$resolved_count   = $conn->query($resolved_claims_query)->fetch_assoc()['c'];
$escalated_count  = $conn->query($escalated_claims_query)->fetch_assoc()['c'];

// ── Jurisdictional Queue (Pending) ───────────────────────────────────────────
$pending = getRecords("
    SELECT c.*, f.title AS item_title, f.category, f.location_found, f.photo_url,
           COALESCE(u.name, '[Deleted User]') AS claimant_name,
           COALESCE(u.email, 'N/A') AS claimant_email
    FROM claims c
    JOIN found_items f  ON c.found_id = f.found_id
    LEFT JOIN users u   ON c.claimant_id = u.user_id
    WHERE (u.residence_type = '$residence_type' OR u.user_id IS NULL) AND c.status = 'pending'
    ORDER BY c.submitted_date ASC
    LIMIT 10
");

// ── Recent Activity for this Jurisdiction ───────────────────────────────────
// This is a bit tricky as audit logs don't directly link to residence type, 
// but we can join with users to see actions done by/to students in this jurisdiction
$recent_logs = $conn->query("
    SELECT al.*, u.name as actor_name
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.user_id
    ORDER BY al.timestamp DESC LIMIT 6
");

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* ── Chairperson Dashboard Styles (Teal/Emerald Theme) ─────────────────── */
.cp-hero {
    background: #1a7a44;
    border-radius: 20px;
    padding: 32px 36px;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
    color: white;
}
.cp-hero::before {
    content: '';
    position: absolute;
    top: -40px; right: -40px;
    width: 200px; height: 200px;
    border-radius: 50%;
    background: rgba(255,255,255,.05);
}
.cp-hero h2 { font-weight: 700; font-size: 1.8rem; }
.cp-hero .subtitle { opacity: .75; font-size: .95rem; }

.stat-pill {
    border-radius: 16px;
    padding: 20px 24px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,.08);
    transition: transform .2s, box-shadow .2s;
    text-decoration: none !important;
    color: inherit;
    background: white;
}
.stat-pill:hover { transform: translateY(-3px); box-shadow: 0 8px 28px rgba(0,0,0,.14); }
.stat-pill .icon-wrap {
    width: 52px; height: 52px;
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem;
    flex-shrink: 0;
}
.stat-pill .num { font-size: 1.9rem; font-weight: 800; line-height: 1; }
.stat-pill .lbl { font-size: .78rem; text-transform: uppercase; letter-spacing: .5px; opacity: .7; }

.pill-primary { background: #f0fff4; color: #1e8449; }
.pill-primary .icon-wrap { background: #e9f7ef; color: #27ae60; }
.pill-warning { background: #fffbf0; color: #b7770d; }
.pill-warning .icon-wrap { background: #fef9e7; color: #f39c12; }
.pill-danger  { background: #fff5f5; color: #c0392b; }
.pill-danger  .icon-wrap { background: #fdecea; color: #e74c3c; }
.pill-info    { background: #f0f8ff; color: #1a5276; }
.pill-info    .icon-wrap { background: #ebf5fb; color: #2980b9; }

.claim-row {
    border: 1px solid var(--border-color, #e8ecf0);
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 12px;
    display: flex; align-items: center; gap: 16px;
    background: var(--card-bg, white);
    transition: box-shadow .2s, transform .2s;
}
.claim-row:hover { box-shadow: 0 6px 20px rgba(0,0,0,.09); transform: translateY(-2px); }
.claim-row.pending-row { border-left: 4px solid #f39c12; }

.claim-thumb {
    width: 60px; height: 60px; border-radius: 12px;
    object-fit: cover; flex-shrink: 0;
}
.claim-thumb-ph {
    width: 60px; height: 60px; border-radius: 12px;
    background: #f4f6f9;
    display: flex; align-items: center; justify-content: center;
    color: #bbb;
}
.claim-info { flex: 1; min-width: 0; }
.claim-info h6 { font-weight: 700; margin-bottom: 2px; }
.claim-meta { font-size: .78rem; color: #888; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">

                <!-- Hero -->
                <div class="cp-hero">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h2><i class="fas fa-user-shield me-2"></i>Chairperson Panel (<?php echo $jurisdiction_label; ?>)</h2>
                            <p class="subtitle mb-0">Hello, <?php echo htmlspecialchars($user['name']); ?>. Manage claims and requests from your jurisdiction.</p>
                        </div>
                        <div class="text-end text-white-50 small">
                            <?php echo date('l, F j, Y'); ?>
                        </div>
                    </div>
                </div>

                <!-- Stats -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="stat-pill pill-warning">
                            <div class="icon-wrap"><i class="fas fa-clock"></i></div>
                            <div>
                                <div class="num"><?php echo $pending_claims; ?></div>
                                <div class="lbl">Pending Review</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-pill pill-primary">
                            <div class="icon-wrap"><i class="fas fa-check-circle"></i></div>
                            <div>
                                <div class="num"><?php echo $resolved_count; ?></div>
                                <div class="lbl">Resolved Claims</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-pill pill-danger">
                            <div class="icon-wrap"><i class="fas fa-exclamation-triangle"></i></div>
                            <div>
                                <div class="num"><?php echo $escalated_count; ?></div>
                                <div class="lbl">Escalated</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-pill pill-info">
                            <div class="icon-wrap"><i class="fas fa-file-alt"></i></div>
                            <div>
                                <div class="num"><?php echo $total_claims; ?></div>
                                <div class="lbl">Total Claims</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Left: Jurisdictional Queue -->
                    <div class="col-lg-8">
                        <div class="card shadow-sm border-0 rounded-4">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h5 class="fw-bold mb-0"><i class="fas fa-list-ul text-primary me-2"></i>My Review Queue</h5>
                                    <a href="<?php echo SITE_URL; ?>admin/pending_reviews.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">View All</a>
                                </div>

                                <?php if (count($pending) > 0): ?>
                                    <?php foreach ($pending as $c): ?>
                                        <div class="claim-row pending-row">
                                            <?php if ($c['photo_url'] && file_exists(__DIR__ . '/../' . $c['photo_url'])): ?>
                                                <img src="<?php echo SITE_URL . $c['photo_url']; ?>" class="claim-thumb" alt="Item">
                                            <?php else: ?>
                                                <div class="claim-thumb-ph"><i class="fas fa-image fa-lg"></i></div>
                                            <?php endif; ?>
                                            <div class="claim-info">
                                                <h6><?php echo htmlspecialchars($c['item_title']); ?></h6>
                                                <div class="claim-meta">
                                                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($c['claimant_name']); ?>
                                                    &nbsp;·&nbsp;
                                                    <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($c['category']); ?>
                                                    &nbsp;·&nbsp;
                                                    <i class="fas fa-calendar me-1"></i><?php echo timeAgo($c['submitted_date']); ?>
                                                </div>
                                            </div>
                                            <a href="<?php echo SITE_URL; ?>claims/verify_claim.php?id=<?php echo $c['claim_id']; ?>" 
                                               class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
                                                Review
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-5 text-muted">
                                        <i class="fas fa-check-circle fa-3x mb-3 text-success opacity-25"></i>
                                        <p class="mb-0">All clear! No pending claims in your jurisdiction.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Quick Actions & Log -->
                    <div class="col-lg-4">
                        <!-- Quick Actions -->
                        <div class="card shadow-sm border-0 rounded-4 mb-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-3">Quick Actions</h5>
                                <div class="d-grid gap-2">
                                    <a href="<?php echo SITE_URL; ?>reports/report_found.php" class="btn btn-emerald text-white" style="background: #27ae60;">
                                        <i class="fas fa-plus-circle me-2"></i>Record Found Item
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>admin/pending_reviews.php" class="btn btn-light border">
                                        <i class="fas fa-tasks me-2"></i>Full Review Queue
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>messages/messages.php" class="btn btn-light border">
                                        <i class="fas fa-envelope me-2"></i>Communicate
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Activity -->
                        <div class="card shadow-sm border-0 rounded-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-3">System Activity</h5>
                                <?php while ($log = $recent_logs->fetch_assoc()): ?>
                                    <div class="d-flex gap-3 mb-3 pb-3 border-bottom last-child-no-border">
                                        <div class="small">
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($log['action']); ?></div>
                                            <div class="text-muted" style="font-size: .75rem;">
                                                <?php echo htmlspecialchars($log['actor_name'] ?? 'System'); ?> · <?php echo timeAgo($log['timestamp']); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
.btn-emerald:hover { background: #219150 !important; }
.last-child-no-border:last-child { border-bottom: none !important; margin-bottom: 0 !important; }
</style>

<?php include '../includes/footer.php'; ?>
