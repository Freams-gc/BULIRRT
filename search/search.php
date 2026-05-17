<?php
require_once '../config.php';
$is_guest = !isLoggedIn();

$search_results = null;
$search_type = $_GET['type'] ?? 'all';
$category = $_GET['category'] ?? 'all';
$keyword = $_GET['keyword'] ?? '';

$conn = getDB();
$categories = ['all', 'Book', 'Phone', 'Laptop', 'Wallet', 'ID', 'Keys', 'Clothing', 'Other'];

if (isset($_GET['search']) ) {
    $keyword_match = "%$keyword%";
    $lost_results = [];
    $found_results = [];
    
    if ($search_type == 'lost' || $search_type == 'all') {
        $sql = "SELECT l.*, COALESCE(u.name, '[Deleted User]') as reporter_name, 'lost' as type FROM lost_items l 
                LEFT JOIN users u ON l.user_id = u.user_id 
                WHERE (l.title LIKE ? OR l.description LIKE ?)";
        $params = [$keyword_match, $keyword_match];
        
        if ($category && $category != 'all') {
            $sql .= " AND l.category = ?";
            $params[] = $category;
        }
        $sql .= " ORDER BY l.reported_date DESC";
        $lost_results = getRecords($sql, str_repeat("s", count($params)), $params);
    }
    
    if ($search_type == 'found' || $search_type == 'all') {
        $sql = "SELECT f.*, COALESCE(u.name, '[Deleted User]') as reporter_name, 'found' as type FROM found_items f 
                LEFT JOIN users u ON f.user_id = u.user_id 
                WHERE (f.title LIKE ? OR f.description LIKE ?)";
        $params = [$keyword_match, $keyword_match];
        
        if ($category && $category != 'all') {
            $sql .= " AND f.category = ?";
            $params[] = $category;
        }
        $sql .= " ORDER BY f.reported_date DESC";
        $found_results = getRecords($sql, str_repeat("s", count($params)), $params);
    }
    
    $search_results = array_merge($lost_results, $found_results);
    usort($search_results, function($a, $b) {
        return strtotime($b['reported_date']) - strtotime($a['reported_date']);
    });
}

$page_title = 'Search Items';
if ($is_guest) {
    include '../includes/guest_header.php';
} else {
    include '../includes/header.php';
    include '../includes/navbar.php';
}
?>

<style>
/* ── Search Premium ──────────────────────────────────────────────────────── */
.sr-search-panel {
    background: white; border-radius: 20px; padding: 30px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.05);
    border: 1px solid rgba(0,0,0,0.05);
    margin-bottom: 30px;
}
.sr-filter-group { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
.sr-input-wrap { flex: 1; min-width: 280px; position: relative; }
.sr-input-wrap i { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: #bdc3c7; }
.sr-input-wrap input { padding-left: 48px; border-radius: 14px; height: 54px; border: 2px solid #ebedef; }
.sr-input-wrap input:focus { border-color: var(--primary-color); box-shadow: none; }

.sr-select { border-radius: 12px; height: 54px; border: 2px solid #ebedef; font-weight: 600; font-size: 0.9rem; }
.sr-btn { height: 54px; border-radius: 14px; padding: 0 30px; font-weight: 700; transition: all 0.3s; }
.sr-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(52,152,219,0.25); }

/* Item Card */
.sr-card {
    background: white; border-radius: 18px; border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 4px 12px rgba(0,0,0,0.03); padding: 18px;
    display: flex; gap: 20px; align-items: center; margin-bottom: 15px;
    transition: all 0.2s ease; text-decoration: none; color: inherit;
}
.sr-card:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(0,0,0,0.1); border-color: #3498db44; }

.sr-type-badge {
    padding: 4px 12px; border-radius: 20px; font-size: 0.68rem; 
    font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;
}
.type-lost  { background: #fee2e2; color: #dc2626; }
.type-found { background: #dcfce7; color: #16a34a; }

.sr-thumb { width: 85px; height: 85px; border-radius: 14px; object-fit: cover; flex-shrink: 0; }
.sr-thumb-ph { 
    width: 85px; height: 85px; border-radius: 14px; background: #f8f9fa;
    display: flex; align-items: center; justify-content: center; color: #bdc3c7; font-size: 1.8rem;
}

.sr-info { flex: 1; min-width: 0; }
.sr-title { font-weight: 700; font-size: 1.1rem; color: #2c3e50; margin-bottom: 4px; }
.sr-meta  { display: flex; flex-wrap: wrap; gap: 12px; font-size: 0.78rem; color: #95a5a6; }
.sr-meta span { display: flex; align-items: center; gap: 6px; }

.sr-status { flex-shrink: 0; text-align: right; }

/* Empty States */
.sr-empty { padding: 80px 20px; text-align: center; }
.sr-empty-img { font-size: 4.5rem; color: #ebedef; margin-bottom: 20px; }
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
                
                <!-- Search Panel -->
                <div class="sr-search-panel">
                    <h3 class="fw-bold mb-4">Find Items</h3>
                    <form method="GET" action="">
                        <div class="sr-filter-group">
                            <div class="sr-input-wrap">
                                <i class="fas fa-search"></i>
                                <input type="text" class="form-control" name="keyword" placeholder="What are you looking for?" value="<?php echo htmlspecialchars($keyword); ?>">
                            </div>
                            <div style="width:160px">
                                <label class="small fw-bold text-muted mb-1 ms-1">Type</label>
                                <select class="form-select sr-select" name="type">
                                    <option value="all" <?php echo $search_type == 'all' ? 'selected' : ''; ?>>All Items</option>
                                    <option value="lost" <?php echo $search_type == 'lost' ? 'selected' : ''; ?>>Lost Items</option>
                                    <option value="found" <?php echo $search_type == 'found' ? 'selected' : ''; ?>>Found Items</option>
                                </select>
                            </div>
                            <div style="width:180px">
                                <label class="small fw-bold text-muted mb-1 ms-1">Category</label>
                                <select class="form-select sr-select" name="category">
                                    <?php foreach($categories as $cat): ?>
                                        <option value="<?php echo $cat; ?>" <?php echo $category == $cat ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($cat); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" name="search" value="1" class="btn btn-primary sr-btn">
                                <i class="fas fa-search me-2"></i>Search
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Results Area -->
                <div class="results-area">
                    <?php if (isset($_GET['search'])): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3 px-2">
                            <h5 class="fw-bold mb-0">Search Results (<?php echo count($search_results); ?>)</h5>
                        </div>

                        <?php if (count($search_results) > 0): ?>
                            <?php foreach ($search_results as $item): 
                                $id_key = $item['type'] . '_id';
                                $item_id = $item[$id_key];
                                $loc_key = ($item['type'] == 'lost') ? 'location_lost' : 'location_found';
                                $date_key = ($item['type'] == 'lost') ? 'date_lost' : 'date_found';
                            ?>
                                <a href="view_item.php?type=<?php echo $item['type']; ?>&id=<?php echo $item_id; ?>" class="sr-card">
                                    <?php if ($item['photo_url'] && file_exists(__DIR__ . '/../' . $item['photo_url'])): ?>
                                        <img src="<?php echo SITE_URL . $item['photo_url']; ?>" class="sr-thumb" alt="Item">
                                    <?php else: ?>
                                        <div class="sr-thumb-ph"><i class="fas fa-image"></i></div>
                                    <?php endif; ?>

                                    <div class="sr-info">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="sr-type-badge type-<?php echo $item['type']; ?>"><?php echo $item['type']; ?></span>
                                            <div class="sr-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                        </div>
                                        <div class="sr-meta">
                                            <span><i class="fas fa-tag"></i> <?php echo $item['category']; ?></span>
                                            <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item[$loc_key]); ?></span>
                                            <span><i class="fas fa-calendar"></i> <?php echo formatDate($item[$date_key]); ?></span>
                                            <span><i class="fas fa-user-circle"></i> By <?php echo htmlspecialchars($item['reporter_name'] ?? 'System/Deleted User'); ?></span>
                                        </div>
                                    </div>

                                    <div class="sr-status">
                                        <?php echo getStatusBadge($item['status']); ?>
                                        <div class="mt-2 text-primary small fw-bold">View Detail <i class="fas fa-arrow-right ms-1"></i></div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="sr-empty">
                                <div class="sr-empty-img"><i class="fas fa-search-minus"></i></div>
                                <h4>No items found</h4>
                                <p class="text-muted">Try adjusting your search terms or filters.</p>
                                <div class="mt-4 d-flex justify-content-center gap-2">
                                    <a href="../reports/report_lost.php" class="btn btn-outline-danger rounded-pill px-4">Report Lost</a>
                                    <a href="../reports/report_found.php" class="btn btn-outline-success rounded-pill px-4">Report Found</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="sr-empty">
                            <div class="sr-empty-img"><i class="fas fa-search"></i></div>
                            <h4>Browse Items</h4>
                            <p class="text-muted">Enter keywords or select filters above to find lost or found belongings.</p>
                        </div>
                    <?php endif; ?>
                </div>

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