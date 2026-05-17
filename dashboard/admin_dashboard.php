<?php
require_once '../config.php';
requireRole(['admin', 'dean']);

$page_title = 'Admin Dashboard';
$page_scripts = ['admin'];

$conn = getDB();

// Core stats
$total_users   = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$total_lost    = $conn->query("SELECT COUNT(*) as c FROM lost_items")->fetch_assoc()['c'];
$total_found   = $conn->query("SELECT COUNT(*) as c FROM found_items")->fetch_assoc()['c'];
$total_claims  = $conn->query("SELECT COUNT(*) as c FROM claims")->fetch_assoc()['c'];
$pending_claims= $conn->query("SELECT COUNT(*) as c FROM claims WHERE status='pending'")->fetch_assoc()['c'];
$approved      = $conn->query("SELECT COUNT(*) as c FROM claims WHERE status='approved'")->fetch_assoc()['c'];
$new_users_week= $conn->query("SELECT COUNT(*) as c FROM users WHERE registration_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['c'];

// Recent activity log with user names
$recent_logs = getRecords("
    SELECT a.*, u.name as user_name
    FROM audit_logs a
    LEFT JOIN users u ON a.user_id = u.user_id
    ORDER BY a.timestamp DESC LIMIT 15
");

// Recent registrations
$new_users = getRecords("SELECT * FROM users ORDER BY registration_date DESC LIMIT 6");

// Category distribution for lost items
$lost_by_cat = $conn->query("SELECT category, COUNT(*) as cnt FROM lost_items GROUP BY category ORDER BY cnt DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* ── Admin Dashboard Premium ────────────────────────────────────────────── */
.adm-stat {
    background: var(--card-bg, #fff);
    border-radius: 18px;
    padding: 22px 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    transition: transform 0.2s, box-shadow 0.2s;
    text-decoration: none;
    color: inherit;
}
.adm-stat:hover { transform: translateY(-4px); box-shadow: 0 10px 32px rgba(0,0,0,0.1); color: inherit; }
.adm-stat-icon {
    width: 56px; height: 56px; border-radius: 16px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.5rem; flex-shrink: 0;
}
.adm-stat-num  { font-size: 2rem; font-weight: 800; line-height: 1; }
.adm-stat-lbl  { font-size: 0.75rem; color: #95a5a6; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.adm-stat-sub  { font-size: 0.72rem; color: #27ae60; font-weight: 600; margin-top: 2px; }
.adm-stat-sub.warn { color: #e67e22; }

/* Icon colour variants */
.icon-blue   { background: rgba(52,152,219,0.12); color: #3498db; }
.icon-red    { background: rgba(231,76,60,0.12);  color: #e74c3c; }
.icon-green  { background: rgba(46,204,113,0.12); color: #2ecc71; }
.icon-orange { background: rgba(243,156,18,0.12); color: #f39c12; }
.icon-purple { background: rgba(155,89,182,0.12); color: #9b59b6; }
.icon-teal   { background: rgba(26,188,156,0.12); color: #1abc9c; }

/* Panel cards */
.adm-panel {
    background: var(--card-bg, #fff);
    border-radius: 18px;
    border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    overflow: hidden;
}
.adm-panel-hdr {
    padding: 18px 22px;
    border-bottom: 1px solid rgba(0,0,0,0.05);
    display: flex; align-items: center; justify-content: space-between;
}
.adm-panel-hdr h6 { margin: 0; font-weight: 700; font-size: 0.95rem; }
.adm-panel-body { padding: 18px 22px; }

/* Activity Log */
.log-item {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 10px 0; border-bottom: 1px solid rgba(0,0,0,0.04);
}
.log-item:last-child { border-bottom: none; }
.log-dot {
    width: 8px; height: 8px; border-radius: 50%; background: #3498db;
    margin-top: 6px; flex-shrink: 0;
}
.log-action { font-size: 0.875rem; font-weight: 600; color: #2c3e50; }
.log-meta   { font-size: 0.75rem; color: #95a5a6; margin-top: 1px; }

/* Quick action buttons */
.qa-btn {
    display: flex; align-items: center; gap: 14px;
    padding: 13px 16px; border-radius: 12px; text-decoration: none;
    border: 1px solid rgba(0,0,0,0.07); background: #fafafa;
    transition: all 0.2s; color: #2c3e50;
    font-weight: 600; font-size: 0.88rem;
}
.qa-btn:hover { background: #f0f4ff; border-color: #3498db; color: #3498db; transform: translateX(4px); }
.qa-btn i { font-size: 1rem; width: 20px; text-align: center; }

/* User avatar chip */
.user-chip {
    display: flex; align-items: center; gap: 10px;
    padding: 8px 12px; border-radius: 12px;
    background: #f8f9fa; border: 1px solid rgba(0,0,0,0.05);
    margin-bottom: 8px;
}
.uc-avatar {
    width: 34px; height: 34px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 0.85rem; color: white; flex-shrink: 0;
}
.uc-name  { font-size: 0.85rem; font-weight: 600; }
.uc-role  { font-size: 0.72rem; color: #95a5a6; }
.uc-date  { font-size: 0.7rem; color: #bdc3c7; margin-left: auto; white-space: nowrap; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">

                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                    <div>
                        <h2 class="fw-bold mb-1"><i class="fas fa-shield-alt me-2 text-danger"></i>Admin Dashboard</h2>
                        <p class="text-muted mb-0 small">System overview and management controls for Busitema University Lost Item Reporting and Recovery Tool.</p>
                    </div>
                    <a href="<?php echo SITE_URL; ?>admin/manage_users.php" class="btn btn-primary rounded-pill px-4 shadow-sm">
                        <i class="fas fa-users me-2"></i>Manage Users
                    </a>
                </div>

                <!-- Core Stats Row -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-4 col-xl-2">
                        <a href="<?php echo SITE_URL; ?>admin/manage_users.php" class="adm-stat">
                            <div class="adm-stat-icon icon-blue"><i class="fas fa-users"></i></div>
                            <div>
                                <div class="adm-stat-num"><?php echo $total_users; ?></div>
                                <div class="adm-stat-lbl">Users</div>
                                <div class="adm-stat-sub">+<?php echo $new_users_week; ?> this week</div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="adm-stat">
                            <div class="adm-stat-icon icon-red"><i class="fas fa-search"></i></div>
                            <div>
                                <div class="adm-stat-num"><?php echo $total_lost; ?></div>
                                <div class="adm-stat-lbl">Lost Items</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="adm-stat">
                            <div class="adm-stat-icon icon-green"><i class="fas fa-hand-holding-heart"></i></div>
                            <div>
                                <div class="adm-stat-num"><?php echo $total_found; ?></div>
                                <div class="adm-stat-lbl">Found Items</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <a href="<?php echo SITE_URL; ?>admin/pending_reviews.php" class="adm-stat">
                            <div class="adm-stat-icon icon-orange"><i class="fas fa-tasks"></i></div>
                            <div>
                                <div class="adm-stat-num"><?php echo $pending_claims; ?></div>
                                <div class="adm-stat-lbl">Pending</div>
                                <?php if ($pending_claims > 0): ?>
                                    <div class="adm-stat-sub warn">Needs review</div>
                                <?php endif; ?>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="adm-stat">
                            <div class="adm-stat-icon icon-teal"><i class="fas fa-check-circle"></i></div>
                            <div>
                                <div class="adm-stat-num"><?php echo $approved; ?></div>
                                <div class="adm-stat-lbl">Returned</div>
                                <div class="adm-stat-sub">Successful</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="adm-stat">
                            <div class="adm-stat-icon icon-purple"><i class="fas fa-file-alt"></i></div>
                            <div>
                                <div class="adm-stat-num"><?php echo $total_claims; ?></div>
                                <div class="adm-stat-lbl">Total Claims</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Grid -->
                <div class="row g-4">

                    <!-- Activity Log -->
                    <div class="col-lg-5">
                        <div class="adm-panel h-100">
                            <div class="adm-panel-hdr">
                                <h6><i class="fas fa-history me-2 text-primary"></i>Recent Activity</h6>
                                <span class="badge bg-primary rounded-pill"><?php echo count($recent_logs); ?></span>
                            </div>
                            <div class="adm-panel-body" style="max-height: 380px; overflow-y: auto;">
                                <?php if (count($recent_logs) > 0): ?>
                                    <?php foreach($recent_logs as $log): ?>
                                        <div class="log-item">
                                            <div class="log-dot"></div>
                                            <div>
                                                <div class="log-action"><?php echo htmlspecialchars($log['action']); ?></div>
                                                <div class="log-meta">
                                                    <i class="fas fa-user me-1"></i>
                                                    <?php echo htmlspecialchars($log['user_name'] ?? 'System'); ?>
                                                    &nbsp;·&nbsp;
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo timeAgo($log['timestamp']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-5 text-muted">
                                        <i class="fas fa-history fa-3x mb-3 opacity-25"></i>
                                        <p>No activity recorded yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right column -->
                    <div class="col-lg-7">
                        <div class="row g-4">

                            <!-- Category Breakdown Chart.js -->
                            <div class="col-12">
                                <div class="adm-panel">
                                    <div class="adm-panel-hdr">
                                        <h6><i class="fas fa-chart-bar me-2 text-success"></i>Lost Items by Category</h6>
                                    </div>
                                    <div class="adm-panel-body">
                                        <canvas id="adminCategoryChart" height="80"></canvas>
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Actions -->
                            <div class="col-md-6">
                                <div class="adm-panel h-100">
                                    <div class="adm-panel-hdr"><h6><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</h6></div>
                                    <div class="adm-panel-body d-flex flex-column gap-2">
                                        <a href="<?php echo SITE_URL; ?>admin/manage_users.php" class="qa-btn"><i class="fas fa-users text-primary"></i> Manage Users</a>
                                        <a href="<?php echo SITE_URL; ?>admin/pending_reviews.php" class="qa-btn"><i class="fas fa-tasks text-warning"></i> Review Queue</a>
                                        <a href="<?php echo SITE_URL; ?>claims/escalated_claims.php" class="qa-btn"><i class="fas fa-exclamation-triangle text-danger"></i> Escalated Claims</a>
                                        <a href="<?php echo SITE_URL; ?>reports/generate_report.php" class="qa-btn"><i class="fas fa-chart-pie text-success"></i> Analytics & Reports</a>
                                        <div class="d-flex gap-2">
                                            <a href="<?php echo SITE_URL; ?>admin/export_csv.php?type=users" class="qa-btn flex-fill text-center justify-content-center" title="Export Users"><i class="fas fa-file-csv text-info"></i> Users</a>
                                            <a href="<?php echo SITE_URL; ?>admin/export_csv.php?type=found" class="qa-btn flex-fill text-center justify-content-center" title="Export Found Items"><i class="fas fa-file-csv text-info"></i> Found</a>
                                            <a href="<?php echo SITE_URL; ?>admin/export_csv.php?type=lost" class="qa-btn flex-fill text-center justify-content-center" title="Export Lost Items"><i class="fas fa-file-csv text-info"></i> Lost</a>
                                        </div>
                                        <a href="<?php echo SITE_URL; ?>admin/archive_items.php" class="qa-btn"><i class="fas fa-archive text-secondary"></i> System Maintenance</a>
                                    </div>
                                </div>
                            </div>

                            <!-- Newest Users -->
                            <div class="col-md-6">
                                <div class="adm-panel h-100">
                                    <div class="adm-panel-hdr">
                                        <h6><i class="fas fa-user-plus me-2 text-purple" style="color:#9b59b6"></i>New Users</h6>
                                        <a href="<?php echo SITE_URL; ?>admin/manage_users.php" class="btn btn-link btn-sm p-0 text-decoration-none small">View all</a>
                                    </div>
                                    <div class="adm-panel-body">
                                        <?php foreach ($new_users as $u):
                                            $hue = crc32($u['name'] ?? '') % 360;
                                            $bg  = "hsl($hue, 55%, 48%)";
                                            $init = strtoupper(substr($u['name'] ?? 'U', 0, 1));
                                        ?>
                                        <div class="user-chip">
                                            <div class="uc-avatar" style="background:<?php echo $bg; ?>"><?php echo $init; ?></div>
                                            <div>
                                                <div class="uc-name"><?php echo htmlspecialchars($u['name'] ?? ''); ?></div>
                                                <div class="uc-role"><?php echo getRoleName($u['role']); ?></div>
                                            </div>
                                            <div class="uc-date"><?php echo date('M d', strtotime($u['registration_date'] ?? 'now')); ?></div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<!-- Chart.js Initialization for Admin Category Chart -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    console.log("Initializing Admin Dashboard Charts...");
    if (typeof Chart === 'undefined') {
        console.error("Chart.js not loaded on Admin Dashboard!");
        return;
    }
    
    <?php if (count($lost_by_cat) > 0): ?>
    const catCtx = document.getElementById('adminCategoryChart');
    if (catCtx) {
        new Chart(catCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($lost_by_cat, 'category')); ?>,
                datasets: [{
                    label: 'Lost Items',
                    data: <?php echo json_encode(array_column($lost_by_cat, 'cnt')); ?>,
                    backgroundColor: '#3b82f6',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [2, 4] }, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
    <?php endif; ?>
});
</script>