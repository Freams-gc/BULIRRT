<?php
require_once '../config.php';
$is_guest = !isLoggedIn();

if (!isset($_GET['type']) || !isset($_GET['id'])) {
    header('Location: ' . SITE_URL . 'search/search.php');
    exit();
}

$type = $_GET['type'];
$id = (int)$_GET['id'];
$conn = getDB();

if ($type == 'lost') {
    $stmt = $conn->prepare("SELECT l.*, 
                            COALESCE(u.name, '[Deleted User]') as reporter_name, 
                            COALESCE(u.email, '') as reporter_email, 
                            COALESCE(u.phone, '') as reporter_phone 
                            FROM lost_items l 
                            LEFT JOIN users u ON l.user_id = u.user_id 
                            WHERE l.lost_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    
    if (!$item) {
        header('Location: ' . SITE_URL . 'search/search.php');
        exit();
    }
    
    // Potentially matching found items
    $matches = getRecords("SELECT f.*, u.name as finder_name FROM found_items f 
                          LEFT JOIN users u ON f.user_id = u.user_id 
                          WHERE f.category = ? AND f.status != 'returned' 
                          AND f.reported_date >= DATE_SUB(?, INTERVAL 30 DAY)
                          ORDER BY f.reported_date DESC LIMIT 4", 
                          "ss", [$item['category'], $item['reported_date']]);
} else {
    $stmt = $conn->prepare("SELECT f.*, 
                            COALESCE(u.name, '[Deleted User]') as reporter_name, 
                            COALESCE(u.email, '') as reporter_email, 
                            COALESCE(u.phone, '') as reporter_phone 
                            FROM found_items f 
                            LEFT JOIN users u ON f.user_id = u.user_id 
                            WHERE f.found_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    
    if (!$item) {
        header('Location: ' . SITE_URL . 'search/search.php');
        exit();
    }
    $matches = [];
}

$page_title = 'View Item Details';
if ($is_guest) {
    include '../includes/guest_header.php';
} else {
    include '../includes/header.php';
    include '../includes/navbar.php';
}
?>

<style>
/* ── Item Detail Premium ─────────────────────────────────────────────────── */
.vi-container {
    background: white; border-radius: 24px; overflow: hidden;
    box-shadow: 0 10px 40px rgba(0,0,0,0.06); border: 1px solid rgba(0,0,0,0.05);
}
.vi-media-section { background: #f8f9fa; display: flex; align-items: center; justify-content: center; min-height: 400px; position: relative; }
.vi-main-img { max-width: 100%; max-height: 500px; object-fit: contain; }
.vi-img-ph { font-size: 5rem; color: #dee2e6; }

.vi-content { padding: 40px; }
.vi-type-label {
    display: inline-block; padding: 5px 14px; border-radius: 30px;
    font-size: 0.75rem; font-weight: 800; text-transform: uppercase;
    letter-spacing: 0.5px; margin-bottom: 15px;
}
.vi-type-lost  { background: #fee2e2; color: #dc2626; }
.vi-type-found { background: #dcfce7; color: #16a34a; }

.vi-title { font-size: 2.2rem; font-weight: 800; color: #2c3e50; margin-bottom: 10px; line-height: 1.2; }
.vi-category { font-size: 0.95rem; font-weight: 600; color: #3498db; margin-bottom: 25px; display: block; }

.vi-desc-box { background: #fafafa; border-radius: 16px; padding: 20px; margin-bottom: 30px; border: 1px solid #f0f0f0; }
.vi-desc-title { font-weight: 700; font-size: 0.9rem; color: #2c3e50; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.5px; }
.vi-desc-text { color: #5d6d7e; line-height: 1.6; margin: 0; }

.vi-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 35px; }
.vi-grid-item { display: flex; align-items: flex-start; gap: 12px; }
.vi-grid-icon { 
    width: 40px; height: 40px; border-radius: 10px; background: #ebf5fb; 
    color: #3498db; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;
}
.vi-grid-label { font-size: 0.75rem; color: #95a5a6; font-weight: 600; margin-bottom: 2px; }
.vi-grid-val   { font-size: 0.95rem; font-weight: 700; color: #2c3e50; }

.vi-reporter-card {
    background: white; border-radius: 18px; border: 1px solid #f0f0f0;
    padding: 20px; display: flex; align-items: center; gap: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.02);
}
.vi-rep-avatar {
    width: 50px; height: 50px; border-radius: 12px; background: var(--secondary-color);
    color: white; display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 1.2rem;
}

/* Match Section */
.vi-matches-hdr { font-weight: 800; color: #2c3e50; display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
.match-item {
    background: white; border-radius: 15px; border: 1px solid #f0f0f0;
    padding: 15px; margin-bottom: 10px; display: flex; align-items: center; gap: 15px;
    transition: all 0.2s; text-decoration: none; color: inherit;
}
.match-item:hover { transform: translateX(5px); border-color: #3498db; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
.match-thumb { width: 50px; height: 50px; border-radius: 10px; object-fit: cover; }
.match-info { flex: 1; min-width: 0; }
.match-title { font-weight: 700; font-size: 0.9rem; margin-bottom: 2px; }
.match-meta { font-size: 0.72rem; color: #95a5a6; }
</style>

<div class="container-fluid">
    <div class="row">
        <?php if (!$is_guest): ?>
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>
        <div class="col-md-9 col-lg-10">
        <?php else: ?>
        <div class="col-12" style="max-width: 1200px; margin: 0 auto;">
        <?php endif; ?>
            <div class="p-4">
                
                <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                    <a href="search.php" class="btn btn-link text-decoration-none text-muted p-0">
                        <i class="fas fa-arrow-left me-1"></i> Back to Search
                    </a>
                    <button class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="window.print()">
                        <i class="fas fa-print me-1"></i> Print / PDF
                    </button>
                </div>

                <style>
                @media print {
                    .sidebar, .navbar, .no-print, .btn, .vi-matches-hdr, .row.g-3 { display: none !important; }
                    .col-md-9, .col-lg-10 { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; }
                    .vi-container { border: 1px solid #eee !important; box-shadow: none !important; margin: 0 !important; }
                    body { background: white !important; }
                    .p-4 { padding: 0 !important; }
                }
                </style>

                <div class="vi-container mb-4">
                    <div class="row g-0">
                        <!-- Left: Image -->
                        <div class="col-lg-5">
                            <div class="vi-media-section">
                                <?php if ($item['photo_url'] && file_exists(__DIR__ . '/../' . $item['photo_url'])): ?>
                                    <img src="<?php echo SITE_URL . $item['photo_url']; ?>" class="vi-main-img" alt="Item photo">
                                <?php else: ?>
                                    <div class="vi-img-ph"><i class="fas fa-image"></i></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Right: Info -->
                        <div class="col-lg-7">
                            <div class="vi-content">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="vi-type-label vi-type-<?php echo $type; ?>">Item <?php echo $type; ?></span>
                                    <?php echo getStatusBadge($item['status']); ?>
                                </div>

                                <h1 class="vi-title"><?php echo htmlspecialchars($item['title']); ?></h1>
                                <span class="vi-category"><i class="fas fa-hashtag me-1"></i><?php echo $item['category']; ?></span>

                                <div class="vi-desc-box">
                                    <div class="vi-desc-title">Description</div>
                                    <p class="vi-desc-text"><?php echo nl2br(htmlspecialchars($item['description'] ?: 'No description provided.')); ?></p>
                                </div>

                                <div class="vi-grid">
                                    <div class="vi-grid-item">
                                        <div class="vi-grid-icon"><i class="fas fa-map-marker-alt"></i></div>
                                        <div>
                                            <div class="vi-grid-label">Location (<?php echo ucfirst($type); ?>)</div>
                                            <div class="vi-grid-val"><?php echo htmlspecialchars(($type == 'lost') ? $item['location_lost'] : $item['location_found']); ?></div>
                                        </div>
                                    </div>
                                    <div class="vi-grid-item">
                                        <div class="vi-grid-icon"><i class="fas fa-calendar-alt"></i></div>
                                        <div>
                                            <div class="vi-grid-label">Date (<?php echo ucfirst($type); ?>)</div>
                                            <div class="vi-grid-val"><?php echo formatDate(($type == 'lost') ? $item['date_lost'] : $item['date_found']); ?></div>
                                        </div>
                                    </div>
                                    <div class="vi-grid-item">
                                        <div class="vi-grid-icon"><i class="fas fa-clock"></i></div>
                                        <div>
                                            <div class="vi-grid-label">Reported On</div>
                                            <div class="vi-grid-val"><?php echo date('M d, Y', strtotime($item['reported_date'])); ?></div>
                                        </div>
                                    </div>
                                    <div class="vi-grid-item">
                                        <div class="vi-grid-icon"><i class="fas fa-shield-alt"></i></div>
                                        <div>
                                            <div class="vi-grid-label">Value Status</div>
                                            <div class="vi-grid-val"><?php echo $item['is_high_value'] ? 'High Value' : 'Standard'; ?></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <div class="vi-desc-title mb-3">Reporter Contact</div>
                                    <div class="vi-reporter-card">
                                        <div class="vi-rep-avatar">
                                            <?php echo strtoupper(substr($item['reporter_name'] ?? 'U', 0, 1)); ?>
                                        </div>
                                        <div>
                                            <?php if ($is_guest): ?>
                                                <div class="fw-bold mb-0 text-dark">Hidden for Guests</div>
                                                <div class="small text-muted">Please log in to view details</div>
                                            <?php else: ?>
                                                <div class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($item['reporter_name'] ?? '[Deleted User]'); ?></div>
                                                <div class="small text-muted"><?php echo htmlspecialchars($item['reporter_email'] ?? ''); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!$is_guest && $item['reporter_phone']): ?>
                                            <div class="ms-auto">
                                                <a href="tel:<?php echo $item['reporter_phone']; ?>" class="btn btn-light btn-sm rounded-circle shadow-sm" title="Call Reporter">
                                                    <i class="fas fa-phone"></i>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="d-grid gap-2">
                                    <?php if ($is_guest && $type == 'found' && $item['status'] != 'claimed' && $item['status'] != 'returned'): ?>
                                        <a href="../auth/login.php" class="btn btn-primary btn-lg rounded-pill shadow">
                                            <i class="fas fa-sign-in-alt me-2"></i>Log In to Claim
                                        </a>
                                    <?php elseif (!$is_guest && $type == 'found' && $item['status'] != 'claimed' && $item['status'] != 'returned' && $item['user_id'] != $_SESSION['user_id']): ?>
                                        <a href="../claims/claim_item.php?found_id=<?php echo $item['found_id']; ?>" class="btn btn-primary btn-lg rounded-pill shadow">
                                            <i class="fas fa-hand-holding-heart me-2"></i>Claim This Item
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if (!$is_guest && ($item['user_id'] == $_SESSION['user_id'] || hasRole(['admin', 'dean']))): ?>
                                        <div class="d-flex gap-2 mt-2">
                                            <a href="edit_item.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>" class="btn btn-warning flex-fill rounded-pill py-2">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </a>
                                            <a href="update_status.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>" class="btn btn-info flex-fill rounded-pill py-2 text-white">
                                                <i class="fas fa-sync me-1"></i>Status
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Potential Matches -->
                <?php if ($type == 'lost' && count($matches) > 0): ?>
                    <h5 class="vi-matches-hdr"><i class="fas fa-magic text-warning"></i> Potential Matches Found</h5>
                    <div class="row g-3">
                        <?php foreach($matches as $m): ?>
                            <div class="col-md-6">
                                <a href="view_item.php?type=found&id=<?php echo $m['found_id']; ?>" class="match-item">
                                    <?php if ($m['photo_url'] && file_exists(__DIR__ . '/../' . $m['photo_url'])): ?>
                                        <img src="<?php echo SITE_URL . $m['photo_url']; ?>" class="match-thumb">
                                    <?php else: ?>
                                        <div class="match-thumb bg-light d-flex align-items-center justify-content-center text-muted"><i class="fas fa-image"></i></div>
                                    <?php endif; ?>
                                    <div class="match-info">
                                        <div class="match-title"><?php echo htmlspecialchars($m['title']); ?></div>
                                        <div class="match-meta">Found at: <?php echo htmlspecialchars($m['location_found']); ?> · <?php echo formatDate($m['date_found']); ?></div>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted small"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php 
if ($is_guest) {
    include '../includes/guest_footer.php';
} else {
    include '../includes/footer.php'; 
}
?>