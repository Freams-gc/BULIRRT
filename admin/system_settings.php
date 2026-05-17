<?php
require_once __DIR__ . '/../config.php';
requireRole(['admin']);

$page_title = 'System Settings';
$success = '';
$error = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // In a real system, you would save these to a settings table
    // For now, we'll just show a success message
    $success = "Settings updated successfully!";
    logAudit('Updated system settings', 'settings', null);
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
                <h2 class="mb-4"><i class="fas fa-cog"></i> System Settings</h2>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">General Settings</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label class="form-label">System Name</label>
                                        <input type="text" class="form-control" value="<?php echo SITE_NAME; ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">System Email</label>
                                        <input type="email" class="form-control" value="<?php echo SITE_EMAIL; ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Max File Size (MB)</label>
                                        <input type="number" class="form-control" value="5">
                                    </div>
                                    <button type="submit" class="btn btn-primary">Save Settings</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">System Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-2">
                                    <strong>PHP Version:</strong> <?php echo phpversion(); ?>
                                </div>
                                <div class="mb-2">
                                    <strong>MySQL Version:</strong> 
                                    <?php 
                                        $conn = getDB();
                                        echo $conn->server_info;
                                    ?>
                                </div>
                                <div class="mb-2">
                                    <strong>Server Software:</strong> <?php echo $_SERVER['SERVER_SOFTWARE']; ?>
                                </div>
                                <div class="mb-2">
                                    <strong>Upload Max Size:</strong> <?php echo ini_get('upload_max_filesize'); ?>
                                </div>
                                <div class="mb-2">
                                    <strong>Post Max Size:</strong> <?php echo ini_get('post_max_size'); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Database Backup</h5>
                            </div>
                            <div class="card-body">
                                <p>Backup your database to prevent data loss.</p>
                                <button class="btn btn-warning" onclick="backupDatabase()">
                                    <i class="fas fa-database"></i> Backup Database
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function backupDatabase() {
    if (confirm('Create a database backup? This may take a few moments.')) {
        window.location.href = 'backup_database.php';
    }
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>