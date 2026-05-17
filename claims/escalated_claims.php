<?php
/**
 * escalated_claims.php
 * Dedicated view for the Dean of Students / Admin to see all claims
 * that have been escalated by a chairperson and await a final decision.
 */
require_once __DIR__ . '/../config.php';
requireRole(['dean', 'admin']);

$page_title   = 'Escalated Claims';
$page_scripts = ['admin'];

$conn = getDB();

// ── Fetch escalated claims with full join info ────────────────────────────────
$escalated = getRecords("
    SELECT c.*,
           f.title          AS item_title,
           f.description    AS item_description,
           f.category,
           f.location_found,
           f.photo_url,
           f.is_high_value,
           u.name           AS claimant_name,
           u.email          AS claimant_email,
           u.phone          AS claimant_phone,
           u.residence_type AS claimant_residence,
           e.escalation_id,
           e.reason         AS escalation_reason,
           e.escalation_date,
           e.status         AS escalation_status,
           eu.name          AS escalated_by_name,
           eu.email         AS escalated_by_email
    FROM claims c
    JOIN found_items f  ON c.found_id      = f.found_id
    JOIN users u        ON c.claimant_id   = u.user_id
    JOIN escalations e  ON c.claim_id      = e.claim_id
    JOIN users eu       ON e.escalated_by  = eu.user_id
    WHERE c.status = 'escalated' AND e.status = 'pending_dean'
    ORDER BY e.escalation_date ASC
");

// ── Resolved escalations (history) ───────────────────────────────────────────
$resolved = getRecords("
    SELECT c.*,
           f.title          AS item_title,
           f.category,
           f.photo_url,
           u.name           AS claimant_name,
           e.reason         AS escalation_reason,
           e.escalation_date,
           e.resolution_date,
           e.final_decision,
           eu.name          AS escalated_by_name,
           rv.name          AS reviewed_by_name
    FROM claims c
    JOIN found_items f  ON c.found_id      = f.found_id
    JOIN users u        ON c.claimant_id   = u.user_id
    JOIN escalations e  ON c.claim_id      = e.claim_id
    JOIN users eu       ON e.escalated_by  = eu.user_id
    LEFT JOIN users rv  ON c.reviewed_by   = rv.user_id
    WHERE e.status = 'resolved'
    ORDER BY e.resolution_date DESC
    LIMIT 20
");

// ── Flash messages ────────────────────────────────────────────────────────────
$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error   = $_SESSION['flash_error']   ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<style>
/* ── Escalated Claims Page ──────────────────────────────────────── */
.page-hero {
    background: #c0392b;
    border-radius: 20px;
    padding: 28px 32px;
    color: white;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
}
.page-hero::after {
    content: '';
    position: absolute;
    right: -30px; top: -30px;
    width: 180px; height: 180px;
    border-radius: 50%;
    background: rgba(255,255,255,.06);
}
.page-hero h3 { font-weight: 700; }

/* ── Escalated card ────────────────────────────────────────────── */
.esc-card {
    border: 0;
    border-radius: 18px;
    box-shadow: 0 4px 22px rgba(0,0,0,.08);
    margin-bottom: 20px;
    overflow: hidden;
    transition: transform .2s, box-shadow .2s;
}
.esc-card:hover { transform: translateY(-3px); box-shadow: 0 10px 32px rgba(0,0,0,.13); }

.esc-card .card-accent {
    height: 5px;
    background: #e74c3c;
}
.esc-card .card-body { padding: 22px 24px; }

.esc-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: #fff5f5;
    color: #c0392b;
    font-size: .75rem;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 20px;
    border: 1px solid #fad7d7;
    text-transform: uppercase;
    letter-spacing: .4px;
}
.high-value-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: #fff8e1;
    color: #b7770d;
    font-size: .75rem;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 20px;
    border: 1px solid #fce4a3;
    text-transform: uppercase;
}

.escalation-box {
    background: #fff8f8;
    border: 1px solid #fad7d7;
    border-left: 4px solid #e74c3c;
    border-radius: 0 12px 12px 0;
    padding: 14px 18px;
    margin-top: 14px;
}
.escalation-box .label {
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: #c0392b;
    margin-bottom: 4px;
}

.item-img {
    width: 90px; height: 90px;
    border-radius: 14px;
    object-fit: cover;
    border: 2px solid rgba(0,0,0,.08);
    flex-shrink: 0;
}
.item-img-ph {
    width: 90px; height: 90px;
    border-radius: 14px;
    background: #f4f6f9;
    display: flex; align-items: center; justify-content: center;
    color: #ccc;
    flex-shrink: 0;
    font-size: 1.8rem;
    border: 2px solid rgba(0,0,0,.05);
}

.claimant-row {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 14px;
    background: var(--light-bg, #f8f9fa);
    border-radius: 12px;
    margin-top: 12px;
}

.action-bar {
    display: flex; gap: 10px; flex-wrap: wrap;
    padding-top: 16px;
    border-top: 1px solid var(--border-color, #eee);
    margin-top: 16px;
}

/* ── History table ─────────────────────────────────────────────── */
.history-table th { font-size: .75rem; text-transform: uppercase; letter-spacing: .4px; color: #888; }
.history-table td { vertical-align: middle; }
.decision-pill {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: .75rem;
    font-weight: 700;
}
.decision-approved { background: #e9f7ef; color: #27ae60; }
.decision-rejected { background: #fdecea; color: #e74c3c; }

/* ── Empty state ───────────────────────────────────────────────── */
.empty-state {
    text-align: center;
    padding: 60px 20px;
}
.empty-state .icon-wrap {
    width: 100px; height: 100px;
    border-radius: 50%;
    background: #e8f8f5;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    color: #27ae60;
    margin-bottom: 20px;
}

/* Tabs */
.nav-pills .nav-link.active { background: #c0392b; }
.nav-pills .nav-link { color: #c0392b; font-weight: 600; }

/* Timeline dot for escalated by */
.by-dot {
    width: 32px; height: 32px;
    border-radius: 50%;
    background: #fdecea;
    display: inline-flex; align-items: center; justify-content: center;
    color: #e74c3c;
    font-size: .8rem;
    flex-shrink: 0;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">

                <!-- Flash messages -->
                <?php if ($flash_success): ?>
                    <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($flash_success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if ($flash_error): ?>
                    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($flash_error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Hero -->
                <div class="page-hero">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div>
                            <h3 class="mb-1"><i class="fas fa-exclamation-triangle me-2"></i>Escalated Claims</h3>
                            <p class="mb-0" style="opacity:.8">Claims escalated by chairpersons that require the Dean's final decision.</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?php echo SITE_URL; ?>dashboard/dean_dashboard.php" class="btn btn-light btn-sm rounded-3 px-3">
                                <i class="fas fa-arrow-left me-1"></i>Dashboard
                            </a>
                            <a href="<?php echo SITE_URL; ?>admin/pending_reviews.php" class="btn btn-outline-light btn-sm rounded-3 px-3">
                                <i class="fas fa-tasks me-1"></i>Full Queue
                            </a>
                        </div>
                    </div>

                    <div class="mt-3 d-flex gap-3 flex-wrap">
                        <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2 text-white text-center">
                            <div style="font-size:1.5rem; font-weight:800;"><?php echo count($escalated); ?></div>
                            <div style="font-size:.7rem; opacity:.8;">AWAITING DECISION</div>
                        </div>
                        <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2 text-white text-center">
                            <div style="font-size:1.5rem; font-weight:800;"><?php echo count($resolved); ?></div>
                            <div style="font-size:.7rem; opacity:.8;">RESOLVED (RECENT)</div>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <ul class="nav nav-pills mb-4" id="escalatedTabs">
                    <li class="nav-item">
                        <a class="nav-link active" href="#pending-tab" data-bs-toggle="pill">
                            <i class="fas fa-fire me-1"></i>Awaiting Decision
                            <span class="badge bg-white text-danger ms-1"><?php echo count($escalated); ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#history-tab" data-bs-toggle="pill">
                            <i class="fas fa-history me-1"></i>Resolution History
                            <span class="badge bg-secondary ms-1"><?php echo count($resolved); ?></span>
                        </a>
                    </li>
                </ul>

                <div class="tab-content">

                    <!-- ── Awaiting Decision ─────────────────────────────── -->
                    <div class="tab-pane fade show active" id="pending-tab">
                        <?php if (count($escalated) > 0): ?>
                            <?php foreach ($escalated as $c): ?>
                                <div class="esc-card card">
                                    <div class="card-accent"></div>
                                    <div class="card-body">
                                        <div class="d-flex gap-3 flex-wrap">

                                            <!-- Thumbnail -->
                                            <?php if ($c['photo_url'] && file_exists(__DIR__ . '/../' . $c['photo_url'])): ?>
                                                <img src="<?php echo SITE_URL . $c['photo_url']; ?>" class="item-img" alt="Item photo">
                                            <?php else: ?>
                                                <div class="item-img-ph"><i class="fas fa-box"></i></div>
                                            <?php endif; ?>

                                            <!-- Main info -->
                                            <div class="flex-grow-1 min-width-0">
                                                <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-2">
                                                    <div>
                                                        <h5 class="mb-1 fw-bold"><?php echo htmlspecialchars($c['item_title']); ?></h5>
                                                        <div class="d-flex flex-wrap gap-2">
                                                            <span class="esc-badge"><i class="fas fa-fire-alt"></i>Escalated</span>
                                                            <?php if ($c['is_high_value']): ?>
                                                                <span class="high-value-badge"><i class="fas fa-star"></i>High Value</span>
                                                            <?php endif; ?>
                                                            <span class="badge bg-light text-secondary border">
                                                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($c['category']); ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="text-end text-muted small">
                                                        <div><i class="fas fa-hashtag me-1"></i>Claim #<?php echo $c['claim_id']; ?></div>
                                                        <div><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($c['location_found']); ?></div>
                                                    </div>
                                                </div>

                                                <!-- Item description snippet -->
                                                <?php if ($c['item_description']): ?>
                                                    <p class="small text-muted mb-0" style="max-height:40px; overflow:hidden; text-overflow:ellipsis;">
                                                        <?php echo htmlspecialchars(substr($c['item_description'], 0, 120)) . (strlen($c['item_description']) > 120 ? '…' : ''); ?>
                                                    </p>
                                                <?php endif; ?>

                                                <!-- Claimant -->
                                                <div class="claimant-row">
                                                    <div class="by-dot"><i class="fas fa-user"></i></div>
                                                    <div>
                                                        <div class="fw-semibold small"><?php echo htmlspecialchars($c['claimant_name']); ?></div>
                                                        <div class="text-muted" style="font-size:.75rem;">
                                                            <?php echo htmlspecialchars($c['claimant_email']); ?>
                                                            <?php if ($c['claimant_phone']): ?>
                                                                &nbsp;·&nbsp;<?php echo htmlspecialchars($c['claimant_phone']); ?>
                                                            <?php endif; ?>
                                                            &nbsp;·&nbsp;<?php echo ucfirst(str_replace('_', '-', $c['claimant_residence'])); ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Escalation reason box -->
                                                <div class="escalation-box">
                                                    <div class="label"><i class="fas fa-exclamation-circle me-1"></i>Escalation Reason</div>
                                                    <div class="small"><?php echo nl2br(htmlspecialchars($c['escalation_reason'])); ?></div>
                                                    <div class="mt-2 text-muted" style="font-size:.72rem;">
                                                        <i class="fas fa-user-shield me-1"></i>
                                                        Escalated by <strong><?php echo htmlspecialchars($c['escalated_by_name']); ?></strong>
                                                        (<?php echo htmlspecialchars($c['escalated_by_email']); ?>)
                                                        &nbsp;&nbsp;
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?php echo date('M d, Y  H:i', strtotime($c['escalation_date'])); ?>
                                                    </div>
                                                </div>

                                                <!-- Actions -->
                                                <div class="action-bar">
                                                    <a href="<?php echo SITE_URL; ?>claims/verify_claim.php?id=<?php echo $c['claim_id']; ?>"
                                                       class="btn btn-danger rounded-3 px-4 fw-semibold shadow-sm">
                                                        <i class="fas fa-gavel me-2"></i>Make Final Decision
                                                    </a>
                                                    <a href="<?php echo SITE_URL; ?>claims/view_claim.php?id=<?php echo $c['claim_id']; ?>"
                                                       class="btn btn-outline-secondary rounded-3 px-3">
                                                        <i class="fas fa-eye me-1"></i>View Full Claim
                                                    </a>
                                                    <!-- Acknowledge inline (if needed) -->
                                                    <form method="POST" action="<?php echo SITE_URL; ?>claims/acknowledge_claim.php" style="display:inline;">
                                                        <input type="hidden" name="claim_id"  value="<?php echo $c['claim_id']; ?>">
                                                        <input type="hidden" name="redirect"   value="<?php echo SITE_URL; ?>claims/escalated_claims.php">
                                                        <button type="submit" class="btn btn-outline-info rounded-3 px-3" title="Acknowledge receipt">
                                                            <i class="fas fa-thumbs-up me-1"></i>Acknowledge
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="icon-wrap"><i class="fas fa-check-double"></i></div>
                                <h4 class="fw-bold">No Escalated Claims</h4>
                                <p class="text-muted">All escalated claims have been resolved. Great work!</p>
                                <a href="<?php echo SITE_URL; ?>admin/pending_reviews.php" class="btn btn-primary rounded-3 px-4 mt-2">
                                    <i class="fas fa-tasks me-2"></i>Go to Review Queue
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- ── Resolution History ───────────────────────────── -->
                    <div class="tab-pane fade" id="history-tab">
                        <?php if (count($resolved) > 0): ?>
                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table history-table mb-0 align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="ps-4">#</th>
                                                    <th>Item</th>
                                                    <th>Claimant</th>
                                                    <th>Escalated By</th>
                                                    <th>Escalation Reason</th>
                                                    <th>Decision</th>
                                                    <th>Reviewed By</th>
                                                    <th>Resolved On</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($resolved as $r): ?>
                                                    <tr>
                                                        <td class="ps-4 text-muted small">#<?php echo $r['claim_id']; ?></td>
                                                        <td>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <?php if ($r['photo_url'] && file_exists(__DIR__ . '/../' . $r['photo_url'])): ?>
                                                                    <img src="<?php echo SITE_URL . $r['photo_url']; ?>"
                                                                         style="width:36px;height:36px;border-radius:8px;object-fit:cover;" alt="img">
                                                                <?php else: ?>
                                                                    <div style="width:36px;height:36px;border-radius:8px;background:#f0f0f0;
                                                                                display:flex;align-items:center;justify-content:center;color:#ccc;">
                                                                        <i class="fas fa-image"></i>
                                                                    </div>
                                                                <?php endif; ?>
                                                                <div>
                                                                    <div class="fw-semibold small"><?php echo htmlspecialchars($r['item_title']); ?></div>
                                                                    <div class="text-muted" style="font-size:.7rem;"><?php echo htmlspecialchars($r['category']); ?></div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="small"><?php echo htmlspecialchars($r['claimant_name']); ?></td>
                                                        <td class="small"><?php echo htmlspecialchars($r['escalated_by_name']); ?></td>
                                                        <td class="small text-muted" style="max-width:200px;">
                                                            <?php echo htmlspecialchars(substr($r['escalation_reason'], 0, 80)) . (strlen($r['escalation_reason']) > 80 ? '…' : ''); ?>
                                                        </td>
                                                        <td>
                                                            <?php $dec = $r['final_decision'] ?? $r['status']; ?>
                                                            <span class="decision-pill <?php echo $dec === 'approved' ? 'decision-approved' : 'decision-rejected'; ?>">
                                                                <?php echo ucfirst($dec); ?>
                                                            </span>
                                                        </td>
                                                        <td class="small"><?php echo htmlspecialchars($r['reviewed_by_name'] ?? '—'); ?></td>
                                                        <td class="small text-muted">
                                                            <?php echo $r['resolution_date'] ? date('M d, Y', strtotime($r['resolution_date'])) : '—'; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="icon-wrap" style="background:#f8f9fa;">
                                    <i class="fas fa-history text-secondary"></i>
                                </div>
                                <h5 class="fw-bold">No History Yet</h5>
                                <p class="text-muted">Resolved escalations will appear here.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                </div><!-- /tab-content -->

            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
