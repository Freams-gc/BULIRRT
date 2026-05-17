<?php
require_once '../config.php';
requireLogin();

// Redirect staff/admin to their specialized dashboards
if (hasRole('admin')) {
    header('Location: admin_dashboard.php');
    exit();
} elseif (hasRole('dean')) {
    header('Location: dean_dashboard.php');
    exit();
} elseif (hasRole(['chairperson_res', 'chairperson_nonres'])) {
    header('Location: chairperson_dashboard.php');
    exit();
}

$user = getUser();
$user_id = $_SESSION['user_id'];

// Get user statistics
$stats = [
    'my_lost'  => getRecord("SELECT COUNT(*) as c FROM lost_items WHERE user_id = ?", "i", [$user_id])['c'],
    'my_found' => getRecord("SELECT COUNT(*) as c FROM found_items WHERE user_id = ?", "i", [$user_id])['c'],
    'my_claims' => getRecord("SELECT COUNT(*) as c FROM claims WHERE claimant_id = ?", "i", [$user_id])['c'],
    'system_found' => getRecord("SELECT COUNT(*) as c FROM found_items WHERE status = 'pending'")['c']
];

// Get recent items (global feed)
$recent_lost = getRecords("
    SELECT l.*, COALESCE(u.name, '[Deleted User]') as reporter_name 
    FROM lost_items l 
    LEFT JOIN users u ON l.user_id = u.user_id 
    ORDER BY l.reported_date DESC LIMIT 4
");

$recent_found = getRecords("
    SELECT f.*, COALESCE(u.name, '[Deleted User]') as reporter_name 
    FROM found_items f 
    LEFT JOIN users u ON f.user_id = u.user_id 
    ORDER BY f.reported_date DESC LIMIT 4
");

$page_title = 'User Dashboard';
include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* Dashboard Specific Adjustments */
.vault-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 15px;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 25px;
}

.vault-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--dark-color);
    margin: 0;
}

.vault-toolbar {
    display: flex;
    gap: 10px;
    align-items: center;
}

.toolbar-btn {
    background: white;
    border: 1px solid #cbd5e1;
    color: #64748b;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 0.9rem;
    transition: all 0.2s;
}

.toolbar-btn:hover, .toolbar-btn.active {
    background: #f1f5f9;
    color: var(--dark-color);
}

.sort-select {
    border: 1px solid #cbd5e1;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 0.9rem;
    color: var(--dark-color);
    outline: none;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4" style="max-width: 1200px; margin: 0 auto; background: white; min-height: calc(100vh - 60px);">
                
                <!-- Header Toolbar (Matches Image) -->
                <div class="vault-header flex-wrap gap-3">
                    <h1 class="vault-title">Dashboard</h1>
                    <div class="vault-toolbar">
                        <button class="toolbar-btn" id="btn-grid" title="Grid View" onclick="setView('grid')"><i class="fas fa-th-large"></i></button>
                        <button class="toolbar-btn" id="btn-list" title="List View" onclick="setView('list')"><i class="fas fa-list"></i></button>
                        <span class="ms-2 fw-bold text-dark d-none d-sm-inline" style="font-size: 0.9rem;">Sort By:</span>
                        <select class="sort-select" id="sortSelect" onchange="window.location.href='dashboard.php?sort='+this.value">
                            <option value="desc" <?php echo (!isset($_GET['sort']) || $_GET['sort'] == 'desc') ? 'selected' : ''; ?>>Date (Newest)</option>
                            <option value="asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'asc') ? 'selected' : ''; ?>>Date (Oldest)</option>
                        </select>
                    </div>
                </div>

                <!-- User Statistics Overview -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-lg-3">
                        <a href="../items/my_items.php" class="text-decoration-none">
                            <div class="stat-card border p-3 d-flex align-items-center" style="border-radius: 12px;">
                                <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-search fa-lg"></i>
                                </div>
                                <div>
                                    <div class="text-muted" style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">My Lost Items</div>
                                    <div class="fw-bold text-dark" style="font-size: 1.5rem; line-height: 1;"><?php echo $stats['my_lost']; ?></div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <a href="../items/my_items.php" class="text-decoration-none">
                            <div class="stat-card border p-3 d-flex align-items-center" style="border-radius: 12px;">
                                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-hand-holding-heart fa-lg"></i>
                                </div>
                                <div>
                                    <div class="text-muted" style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">My Found Items</div>
                                    <div class="fw-bold text-dark" style="font-size: 1.5rem; line-height: 1;"><?php echo $stats['my_found']; ?></div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <a href="../claims/my_claims.php" class="text-decoration-none">
                            <div class="stat-card border p-3 d-flex align-items-center" style="border-radius: 12px;">
                                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-file-alt fa-lg"></i>
                                </div>
                                <div>
                                    <div class="text-muted" style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">My Claims</div>
                                    <div class="fw-bold text-dark" style="font-size: 1.5rem; line-height: 1;"><?php echo $stats['my_claims']; ?></div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <a href="../search/search.php" class="text-decoration-none">
                            <div class="stat-card border p-3 d-flex align-items-center" style="border-radius: 12px;">
                                <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle me-3" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-boxes fa-lg"></i>
                                </div>
                                <div>
                                    <div class="text-muted" style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">System Found Items</div>
                                    <div class="fw-bold text-dark" style="font-size: 1.5rem; line-height: 1;"><?php echo $stats['system_found']; ?></div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="mb-3 text-muted" style="font-size: 0.9rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 5px; display: flex; justify-content: space-between; align-items: center;">
                    <span>Global Recent Activity <i class="fas fa-caret-down"></i></span>
                    <a href="../search/search.php" class="btn btn-sm btn-light border text-decoration-none" style="font-size: 0.8rem;"><i class="fas fa-search me-1"></i> Search All</a>
                </div>

                <!-- Activity Feed Container -->
                <div class="row g-3" id="feed-container">
                    <?php 
                    // Combine recent items for a unified grid view
                    $all_recent = array_merge(
                        array_map(function($i) { $i['feed_type'] = 'lost'; return $i; }, $recent_lost),
                        array_map(function($i) { $i['feed_type'] = 'found'; return $i; }, $recent_found)
                    );
                    
                    // Apply Sorting
                    $sort_order = isset($_GET['sort']) ? $_GET['sort'] : 'desc';
                    usort($all_recent, function($a, $b) use ($sort_order) {
                        if ($sort_order === 'asc') {
                            return strtotime($a['reported_date']) - strtotime($b['reported_date']);
                        } else {
                            return strtotime($b['reported_date']) - strtotime($a['reported_date']);
                        }
                    });
                    
                    if (count($all_recent) > 0): 
                        foreach ($all_recent as $item): 
                            $is_lost = $item['feed_type'] === 'lost';
                            $id_field = $is_lost ? 'lost_id' : 'found_id';
                            $type = $is_lost ? 'lost' : 'found';
                            $icon = $is_lost ? 'fa-search text-danger' : 'fa-hand-holding-heart text-success';
                    ?>
                        <div class="feed-col col-12 col-sm-6 col-md-4 col-lg-3">
                            <a href="../search/view_item.php?type=<?php echo $type; ?>&id=<?php echo $item[$id_field]; ?>" class="text-decoration-none text-dark">
                                <div class="item-card item-card-hover feed-card" style="transition: all 0.2s; display: flex; align-items: center; text-align: center;">
                                    <?php if ($item['photo_url'] && file_exists(__DIR__ . '/../' . $item['photo_url'])): ?>
                                        <img src="<?php echo SITE_URL . $item['photo_url']; ?>" class="feed-img" style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; margin-bottom: 15px; border: 1px solid #e2e8f0;">
                                    <?php else: ?>
                                        <div class="feed-img" style="width: 60px; height: 60px; border-radius: 50%; background: #f8fafc; display: flex; align-items: center; justify-content: center; margin-bottom: 15px; border: 1px solid #e2e8f0; flex-shrink: 0;">
                                            <i class="fas <?php echo $icon; ?> fa-lg"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="feed-details" style="width: 100%; overflow: hidden;">
                                        <div class="fw-bold text-truncate w-100 mb-1" style="font-size: 0.95rem; color: #1e293b;">
                                            <?php echo htmlspecialchars($item['title']); ?>
                                        </div>
                                        
                                        <div class="text-muted text-truncate w-100" style="font-size: 0.75rem;">
                                            <span class="badge <?php echo $is_lost ? 'bg-danger' : 'bg-success'; ?> bg-opacity-10 text-<?php echo $is_lost ? 'danger' : 'success'; ?> me-1" style="font-size: 0.65rem;">
                                                <?php echo strtoupper($type); ?>
                                            </span>
                                            <?php echo date('M d, Y', strtotime($item['reported_date'])); ?>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php 
                        endforeach; 
                    else: 
                    ?>
                        <div class="col-12 text-center py-5 text-muted">
                            <p>No recent activity in the system.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// View Toggling Logic (Grid vs List)
function setView(mode) {
    const container = document.getElementById('feed-container');
    const cols = container.querySelectorAll('.feed-col');
    const cards = container.querySelectorAll('.feed-card');
    const imgs = container.querySelectorAll('.feed-img');
    const details = container.querySelectorAll('.feed-details');
    
    document.getElementById('btn-grid').classList.remove('active');
    document.getElementById('btn-list').classList.remove('active');
    
    if (mode === 'list') {
        document.getElementById('btn-list').classList.add('active');
        cols.forEach(col => col.className = 'feed-col col-12 col-md-6');
        cards.forEach(card => {
            card.style.flexDirection = 'row';
            card.style.textAlign = 'left';
            card.style.padding = '12px 15px';
        });
        imgs.forEach(img => {
            img.style.marginBottom = '0';
            img.style.marginRight = '15px';
            img.style.width = '45px';
            img.style.height = '45px';
        });
        details.forEach(detail => detail.style.width = 'calc(100% - 60px)');
        localStorage.setItem('dashboardView', 'list');
    } else {
        document.getElementById('btn-grid').classList.add('active');
        cols.forEach(col => col.className = 'feed-col col-12 col-sm-6 col-md-4 col-lg-3');
        cards.forEach(card => {
            card.style.flexDirection = 'column';
            card.style.textAlign = 'center';
            card.style.padding = '1.5rem';
        });
        imgs.forEach(img => {
            img.style.marginBottom = '15px';
            img.style.marginRight = '0';
            img.style.width = '60px';
            img.style.height = '60px';
        });
        details.forEach(detail => detail.style.width = '100%');
        localStorage.setItem('dashboardView', 'grid');
    }
}

// Restore saved view on load
document.addEventListener('DOMContentLoaded', () => {
    const savedView = localStorage.getItem('dashboardView') || 'grid';
    setView(savedView);
});
</script>

<!-- Floating Action Button -->
<div class="fab-container">
    <a href="../reports/report_lost.php" class="fab-btn" title="Report Item">
        <i class="fas fa-plus"></i>
    </a>
</div>

<?php include '../includes/footer.php'; ?>