<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$page_title = 'Update Item Status';
$success = '';
$error = '';

if (!isset($_GET['type']) || !isset($_GET['id'])) {
    header('Location: search.php');
    exit();
}

$type = sanitize($_GET['type']);
$id = (int)$_GET['id'];
$conn = getDB();
$item = null;

if ($type == 'lost') {
    $item = getRecord("SELECT * FROM lost_items WHERE lost_id = ?", "i", [$id]);
} elseif ($type == 'found') {
    $item = getRecord("SELECT * FROM found_items WHERE found_id = ?", "i", [$id]);
}

if (!$item) {
    header('Location: search.php');
    exit();
}

// Check authorization (only item owner or admin/chairperson can edit)
if ($item['user_id'] != $_SESSION['user_id'] && !hasRole(['chairperson_res', 'chairperson_nonres', 'dean', 'admin'])) {
    header('Location: view_item.php?type=' . $type . '&id=' . $id);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = sanitize($_POST['status']);
    
    // Status validation
    $valid_lost = ['pending', 'under_investigation', 'matched', 'returned', 'archived'];
    $valid_found = ['pending_review', 'matched', 'claimed', 'returned', 'archived'];
    
    $valid = false;
    if ($type == 'lost' && in_array($status, $valid_lost)) $valid = true;
    if ($type == 'found' && in_array($status, $valid_found)) $valid = true;
    
    if ($valid) {
        if ($type == 'lost') {
            $stmt = $conn->prepare("UPDATE lost_items SET status = ? WHERE lost_id = ?");
        } else {
            $stmt = $conn->prepare("UPDATE found_items SET status = ? WHERE found_id = ?");
        }
        $stmt->bind_param("si", $status, $id);
        
        if ($stmt->execute()) {
            logAudit('Updated item status', "{$type}_items", $id, $item['status'], $status);
            header("Location: view_item.php?type={$type}&id={$id}");
            exit();
        } else {
            $error = "Failed to update status.";
        }
    } else {
        $error = "Invalid status selected.";
    }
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-sync"></i> Update Status</h2>
                    <a href="view_item.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Item
                    </a>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="card shadow-sm form-card" style="max-width: 600px;">
                    <div class="card-body">
                        <h5><?php echo htmlspecialchars($item['title']); ?></h5>
                        <p class="text-muted mb-4">Current Status: <?php echo getStatusBadge($item['status']); ?></p>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">New Status *</label>
                                <select class="form-select" name="status" required>
                                    <?php if ($type == 'lost'): ?>
                                        <option value="pending" <?php echo $item['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="under_investigation" <?php echo $item['status'] == 'under_investigation' ? 'selected' : ''; ?>>Under Investigation</option>
                                        <option value="matched" <?php echo $item['status'] == 'matched' ? 'selected' : ''; ?>>Matched</option>
                                        <option value="returned" <?php echo $item['status'] == 'returned' ? 'selected' : ''; ?>>Returned (Resolved)</option>
                                        <option value="archived" <?php echo $item['status'] == 'archived' ? 'selected' : ''; ?>>Archived</option>
                                    <?php else: ?>
                                        <option value="pending_review" <?php echo $item['status'] == 'pending_review' ? 'selected' : ''; ?>>Pending Review</option>
                                        <option value="matched" <?php echo $item['status'] == 'matched' ? 'selected' : ''; ?>>Matched</option>
                                        <option value="claimed" <?php echo $item['status'] == 'claimed' ? 'selected' : ''; ?>>Claimed</option>
                                        <option value="returned" <?php echo $item['status'] == 'returned' ? 'selected' : ''; ?>>Returned (Resolved)</option>
                                        <option value="archived" <?php echo $item['status'] == 'archived' ? 'selected' : ''; ?>>Archived</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-save"></i> Update Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
