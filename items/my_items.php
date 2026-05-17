<?php
require_once '../config.php';
requireLogin();

$page_title = 'My Items';
$page_scripts = ['items'];

$user_id    = $_SESSION['user_id'];
$lost_items  = getRecords("SELECT * FROM lost_items  WHERE user_id = ? ORDER BY reported_date DESC", "i", [$user_id]);
$found_items = getRecords("SELECT * FROM found_items WHERE user_id = ? ORDER BY reported_date DESC", "i", [$user_id]);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* ── My Items Premium ───────────────────────────────────────────────────── */
.mi-tab-pills { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }
.mi-tab-pill {
    padding: 10px 24px; border-radius: 30px; font-weight: 700;
    font-size: 0.85rem; border: 2px solid rgba(0,0,0,0.08);
    cursor: pointer; transition: all 0.2s; background: #f8f9fa; color: #7f8c8d;
    text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
}
.mi-tab-pill.active, .mi-tab-pill:hover {
    background: var(--primary-color, #3498db);
    border-color: var(--primary-color, #3498db);
    color: white;
}
.mi-tab-pill .pill-count {
    background: rgba(255,255,255,0.3); border-radius: 10px;
    padding: 1px 7px; font-size: 0.75rem;
}
.mi-tab-pill:not(.active) .pill-count { background: rgba(0,0,0,0.08); color: #555; }

.mi-tab-pane { display: none; }
.mi-tab-pane.active { display: block; }

/* Item Card */
.mi-card {
    background: var(--card-bg, #fff);
    border-radius: 16px;
    border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 4px 16px rgba(0,0,0,0.05);
    padding: 18px;
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 12px;
    transition: transform 0.18s, box-shadow 0.18s;
}
.mi-card:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(0,0,0,0.09); }

.mi-thumb {
    width: 70px; height: 70px; border-radius: 14px;
    object-fit: cover; flex-shrink: 0;
}
.mi-thumb-ph {
    width: 70px; height: 70px; border-radius: 14px;
    background: #f1f3f5; display: flex; align-items: center;
    justify-content: center; color: #bdc3c7; font-size: 1.5rem; flex-shrink: 0;
}

.mi-info { flex: 1; min-width: 0; }
.mi-title { font-weight: 700; font-size: 0.97rem; color: #2c3e50; margin-bottom: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.mi-meta  { font-size: 0.78rem; color: #95a5a6; display: flex; flex-wrap: wrap; gap: 8px; }
.mi-meta i { color: #bdc3c7; }

.mi-desc { font-size: 0.82rem; color: #7f8c8d; margin-top: 5px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

.mi-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; flex-shrink: 0; }

/* Lost accent bar */
.mi-card.lost-card  { border-left: 4px solid #e74c3c; }
.mi-card.found-card { border-left: 4px solid #2ecc71; }

/* Empty state */
.mi-empty { text-align: center; padding: 60px 20px; color: #bdc3c7; }
.mi-empty i { font-size: 4rem; margin-bottom: 16px; }
.mi-empty h5 { color: #95a5a6; }

/* Header action bar */
.mi-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">

                <!-- Header -->
                <div class="mi-header">
                    <div>
                        <h2 class="fw-bold mb-1"><i class="fas fa-boxes me-2 text-primary"></i>My Items</h2>
                        <p class="text-muted mb-0 small">All items you have reported — lost and found.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="../reports/report_lost.php" class="btn btn-outline-danger rounded-pill px-3">
                            <i class="fas fa-frown me-2"></i>Report Lost
                        </a>
                        <a href="../reports/report_found.php" class="btn btn-outline-success rounded-pill px-3">
                            <i class="fas fa-smile me-2"></i>Report Found
                        </a>
                    </div>
                </div>

                <!-- Tab Pills -->
                <div class="mi-tab-pills">
                    <a class="mi-tab-pill active" href="#" onclick="switchTab('lost', this); return false;">
                        <i class="fas fa-search"></i> Lost Items
                        <span class="pill-count"><?php echo count($lost_items); ?></span>
                    </a>
                    <a class="mi-tab-pill" href="#" onclick="switchTab('found', this); return false;">
                        <i class="fas fa-hand-holding-heart"></i> Found Items
                        <span class="pill-count"><?php echo count($found_items); ?></span>
                    </a>
                </div>

                <!-- Lost Tab -->
                <div class="mi-tab-pane active" id="tab-lost">
                    <?php if (count($lost_items) > 0): ?>
                        <?php foreach ($lost_items as $item): ?>
                            <div class="mi-card lost-card">
                                <?php if ($item['photo_url'] && file_exists(__DIR__ . '/../' . $item['photo_url'])): ?>
                                    <img src="<?php echo SITE_URL . $item['photo_url']; ?>" class="mi-thumb" alt="Item">
                                <?php else: ?>
                                    <div class="mi-thumb-ph"><i class="fas fa-image"></i></div>
                                <?php endif; ?>

                                <div class="mi-info">
                                    <div class="mi-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                    <div class="mi-meta">
                                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($item['category']); ?></span>
                                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location_lost']); ?></span>
                                        <span><i class="fas fa-calendar"></i> <?php echo formatDate($item['date_lost']); ?></span>
                                        <span><i class="fas fa-clock"></i> <?php echo timeAgo($item['reported_date']); ?></span>
                                    </div>
                                    <?php if ($item['description']): ?>
                                        <div class="mi-desc"><?php echo htmlspecialchars($item['description']); ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mi-actions">
                                    <?php echo getStatusBadge($item['status']); ?>
                                    <div class="d-flex gap-2">
                                        <a href="../search/view_item.php?type=lost&id=<?php echo $item['lost_id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <i class="fas fa-eye me-1"></i>View
                                        </a>
                                        <?php if ($item['status'] === 'pending'): ?>
                                            <a href="../search/edit_item.php?type=lost&id=<?php echo $item['lost_id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill px-3">
                                                <i class="fas fa-pen me-1"></i>Edit
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="mi-empty">
                            <i class="fas fa-search d-block"></i>
                            <h5>No lost items reported yet</h5>
                            <p class="small">Did you lose something on campus? Report it and we'll help you find it.</p>
                            <a href="../reports/report_lost.php" class="btn btn-danger rounded-pill px-4 mt-2">
                                <i class="fas fa-plus me-2"></i>Report Lost Item
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Found Tab -->
                <div class="mi-tab-pane" id="tab-found">
                    <?php if (count($found_items) > 0): ?>
                        <?php foreach ($found_items as $item): ?>
                            <div class="mi-card found-card">
                                <?php if ($item['photo_url'] && file_exists(__DIR__ . '/../' . $item['photo_url'])): ?>
                                    <img src="<?php echo SITE_URL . $item['photo_url']; ?>" class="mi-thumb" alt="Item">
                                <?php else: ?>
                                    <div class="mi-thumb-ph"><i class="fas fa-image"></i></div>
                                <?php endif; ?>

                                <div class="mi-info">
                                    <div class="mi-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                    <div class="mi-meta">
                                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($item['category']); ?></span>
                                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location_found']); ?></span>
                                        <span><i class="fas fa-calendar"></i> <?php echo formatDate($item['date_found']); ?></span>
                                        <span><i class="fas fa-clock"></i> <?php echo timeAgo($item['reported_date']); ?></span>
                                    </div>
                                    <?php if ($item['description']): ?>
                                        <div class="mi-desc"><?php echo htmlspecialchars($item['description']); ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mi-actions">
                                    <?php echo getStatusBadge($item['status']); ?>
                                    <a href="../search/view_item.php?type=found&id=<?php echo $item['found_id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="mi-empty">
                            <i class="fas fa-hand-holding-heart d-block"></i>
                            <h5>No found items reported yet</h5>
                            <p class="small">Found something on campus? Help its owner by reporting it here.</p>
                            <a href="../reports/report_found.php" class="btn btn-success rounded-pill px-4 mt-2">
                                <i class="fas fa-plus me-2"></i>Report Found Item
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
function switchTab(tab, el) {
    document.querySelectorAll('.mi-tab-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.mi-tab-pill').forEach(p => p.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    el.classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>