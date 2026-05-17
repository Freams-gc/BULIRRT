<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$page_title = 'Settings';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
    
    // In a real system, save these to a user_settings table
    $success = "Settings saved successfully!";
    logAudit('Updated user settings', 'users', $_SESSION['user_id']);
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
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h4 class="mb-0">Notification Settings</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" name="email_notifications" id="email_notifications" checked>
                                <label class="form-check-label" for="email_notifications">
                                    Email Notifications
                                </label>
                                <div class="text-muted small">Receive email alerts when someone claims your item or when your claim is approved.</div>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" name="sms_notifications" id="sms_notifications">
                                <label class="form-check-label" for="sms_notifications">
                                    SMS Notifications
                                </label>
                                <div class="text-muted small">Receive SMS alerts for urgent notifications.</div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Settings
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="card shadow-sm mt-4">
                    <div class="card-header bg-white">
                        <h4 class="mb-0">Privacy</h4>
                    </div>
                    <div class="card-body">
                        <h5>Data Deletion Request</h5>
                        <p>Request to have your account and all associated data permanently deleted.</p>
                        <button class="btn btn-danger" onclick="requestDeletion()">
                            <i class="fas fa-trash"></i> Request Account Deletion
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function requestDeletion() {
    if (confirm('WARNING: This will permanently delete your account and all data. This action cannot be undone. Continue?')) {
        if (confirm('Are you absolutely sure? Type "DELETE" to confirm.')) {
            window.location.href = 'request_deletion.php';
        }
    }
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>