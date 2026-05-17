<?php
require_once '../config.php';
requireRole(['admin']);

$page_title = 'Archive Old Data';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['run_archive'])) {
    $conn = getDB();
    
    // We will delete items that are 'returned' and older than 365 days
    $threshold = date('Y-m-d H:i:s', strtotime('-365 days'));
    
    $conn->begin_transaction();
    try {
        // Find old lost items to delete their photos
        $stmt_lost = $conn->prepare("SELECT lost_id, photo_url FROM lost_items WHERE status = 'returned' AND reported_date < ?");
        $stmt_lost->bind_param("s", $threshold);
        $stmt_lost->execute();
        $res_lost = $stmt_lost->get_result();
        
        $lost_deleted_count = 0;
        while ($row = $res_lost->fetch_assoc()) {
            if (!empty($row['photo_url']) && file_exists(__DIR__ . '/../' . $row['photo_url'])) {
                unlink(__DIR__ . '/../' . $row['photo_url']);
            }
            $lost_deleted_count++;
        }
        
        // Find old found items to delete their photos
        $stmt_found = $conn->prepare("SELECT found_id, photo_url FROM found_items WHERE status = 'returned' AND reported_date < ?");
        $stmt_found->bind_param("s", $threshold);
        $stmt_found->execute();
        $res_found = $stmt_found->get_result();
        
        $found_deleted_count = 0;
        while ($row = $res_found->fetch_assoc()) {
            if (!empty($row['photo_url']) && file_exists(__DIR__ . '/../' . $row['photo_url'])) {
                unlink(__DIR__ . '/../' . $row['photo_url']);
            }
            $found_deleted_count++;
        }
        
        // Now delete from DB (Claims associated with found_id will be cascaded if foreign keys are set, otherwise we delete claims first)
        $conn->query("DELETE FROM claims WHERE found_id IN (SELECT found_id FROM found_items WHERE status = 'returned' AND reported_date < '$threshold')");
        $conn->query("DELETE FROM found_items WHERE status = 'returned' AND reported_date < '$threshold'");
        $conn->query("DELETE FROM lost_items WHERE status = 'returned' AND reported_date < '$threshold'");
        
        $conn->commit();
        $total_deleted = $lost_deleted_count + $found_deleted_count;
        $success = "Successfully archived and removed {$total_deleted} old records.";
        logAudit("Ran data archive, removed {$total_deleted} records", 'system', $_SESSION['user_id']);
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error during archiving: " . $e->getMessage();
    }
}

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
                <h2 class="mb-4"><i class="fas fa-archive text-primary me-2"></i> System Maintenance</h2>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px;">
                    <div class="card-body p-4">
                        <h4 class="card-title fw-bold">Data Archiving Tool</h4>
                        <p class="text-muted">Running this tool will permanently delete all Lost and Found items (and their associated photos and claims) that have a status of <strong>Returned</strong> and are older than <strong>1 year (365 days)</strong>.</p>
                        <p class="text-danger fw-bold"><i class="fas fa-exclamation-circle me-1"></i> Warning: This action cannot be undone.</p>
                        
                        <form method="POST" action="" onsubmit="return confirm('Are you sure you want to permanently delete records older than 1 year?');">
                            <button type="submit" name="run_archive" class="btn btn-danger py-2 px-4 rounded-pill">
                                <i class="fas fa-trash-alt me-2"></i> Run Cleanup
                            </button>
                        </form>
                    </div>
                </div>

                <a href="../dashboard/admin_dashboard.php" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
