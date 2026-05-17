<?php
require_once '../config.php';
requireLogin();

$page_title = 'Notifications';
$page_scripts = ['notifications'];

$conn = getDB();
$user_id = $_SESSION['user_id'];

// Get notifications
$notifications = getRecords("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC", "i", [$user_id]);

// Mark all as read (optional logic: you could mark only when they click, but the original code marks all on page load)
$conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* ── Notifications Premium ──────────────────────────────────────────────── */
.nt-card {
    background: white; border-radius: 18px; border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 4px 12px rgba(0,0,0,0.03); padding: 20px;
    display: flex; gap: 18px; align-items: flex-start; margin-bottom: 15px;
    transition: all 0.2s ease;
}
.nt-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.06); }

.nt-icon-wrap {
    width: 48px; height: 48px; border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem; flex-shrink: 0;
}

/* Notification Types */
.nt-info    { border-left: 4px solid #3498db; }
.nt-info .nt-icon-wrap    { background: rgba(52,152,219,0.1); color: #3498db; }

.nt-success { border-left: 4px solid #2ecc71; }
.nt-success .nt-icon-wrap { background: rgba(46,204,113,0.1); color: #2ecc71; }

.nt-warning { border-left: 4px solid #f39c12; }
.nt-warning .nt-icon-wrap { background: rgba(243,156,18,0.1);  color: #f39c12; }

.nt-danger  { border-left: 4px solid #e74c3c; }
.nt-danger .nt-icon-wrap  { background: rgba(231,76,60,0.1);  color: #e74c3c; }

.nt-content { flex: 1; min-width: 0; }
.nt-title { font-weight: 700; font-size: 1rem; color: #2c3e50; margin-bottom: 4px; }
.nt-msg   { font-size: 0.88rem; color: #5d6d7e; line-height: 1.5; }
.nt-time  { font-size: 0.72rem; color: #95a5a6; margin-top: 10px; display: block; font-weight: 600; }

.nt-empty { text-align: center; padding: 80px 20px; color: #bdc3c7; }
.nt-empty i { font-size: 5rem; color: #f0f0f0; margin-bottom: 25px; }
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
                        <h2 class="fw-bold mb-1"><i class="fas fa-bell me-2 text-primary"></i>Notifications</h2>
                        <p class="text-muted mb-0 small">Personal alerts and updates about your items and claims.</p>
                    </div>
                </div>

                <?php if (count($notifications) > 0): ?>
                    <?php foreach ($notifications as $n): 
                        $type = $n['type'] ?: 'info';
                        $icon = 'info-circle';
                        if ($type == 'success') $icon = 'check-circle';
                        if ($type == 'warning') $icon = 'exclamation-triangle';
                        if ($type == 'danger')  $icon = 'times-circle';
                    ?>
                        <div class="nt-card nt-<?php echo $type; ?>">
                            <div class="nt-icon-wrap">
                                <i class="fas fa-<?php echo $icon; ?>"></i>
                            </div>
                            <div class="nt-content">
                                <div class="nt-title"><?php echo htmlspecialchars($n['title']); ?></div>
                                <div class="nt-msg"><?php echo htmlspecialchars($n['message']); ?></div>
                                <span class="nt-time"><i class="fas fa-clock me-1"></i><?php echo timeAgo($n['created_at']); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="nt-empty">
                        <i class="fas fa-bell-slash"></i>
                        <h5>All caught up!</h5>
                        <p class="small text-muted">You have no new or recent notifications to show.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>