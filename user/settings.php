<?php
require_once '../config.php';
requireLogin();

$page_title = 'Settings';

// Fetch current user settings
$conn = getDB();
$stmt = $conn->prepare("SELECT theme, email_notifications, sms_notifications, profile_visibility, language FROM users WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user_settings = $result->fetch_assoc();
$stmt->close();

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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0">System Settings</h2>
                    <div id="save-status" class="text-muted small">
                        <i class="fas fa-check-circle me-1"></i> All changes saved
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <!-- Notifications Card -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0"><i class="fas fa-bell me-2 text-primary"></i> Notifications</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-4">
                                    <div class="form-check form-switch d-flex justify-content-between align-items-start ps-0">
                                        <div>
                                            <label class="form-check-label h6 mb-1" for="email_notifications">Email Alerts</label>
                                            <p class="text-muted small mb-0">Receive instant updates about your items via email.</p>
                                        </div>
                                        <input type="checkbox" class="form-check-input ms-2 auto-save" id="email_notifications" <?php echo $user_settings['email_notifications'] ? 'checked' : ''; ?>>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <div class="form-check form-switch d-flex justify-content-between align-items-start ps-0">
                                        <div>
                                            <label class="form-check-label h6 mb-1" for="sms_notifications">SMS Alerts</label>
                                            <p class="text-muted small mb-0">Get urgent text messages for critical item matches.</p>
                                        </div>
                                        <input type="checkbox" class="form-check-input ms-2 auto-save" id="sms_notifications" <?php echo $user_settings['sms_notifications'] ? 'checked' : ''; ?>>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Appearance Card -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0"><i class="fas fa-palette me-2 text-primary"></i> Appearance & Language</h5>
                            </div>
                            <div class="card-body">
                                <h6 class="mb-3 font-weight-bold">System Theme</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-6">
                                        <input type="radio" class="btn-check auto-save" name="theme" id="theme-light" value="light" <?php echo ($user_settings['theme'] ?? 'light') == 'light' ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-primary w-100 p-3 d-flex flex-column align-items-center" for="theme-light">
                                            <i class="fas fa-sun fa-2x mb-2"></i>
                                            <span>Light Mode</span>
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <input type="radio" class="btn-check auto-save" name="theme" id="theme-dark" value="dark" <?php echo ($user_settings['theme'] ?? 'light') == 'dark' ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-primary w-100 p-3 d-flex flex-column align-items-center" for="theme-dark">
                                            <i class="fas fa-moon fa-2x mb-2"></i>
                                            <span>Dark Mode</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label h6">System Language</label>
                                    <select class="form-select auto-save" id="language">
                                        <option value="en" <?php echo $user_settings['language'] == 'en' ? 'selected' : ''; ?>>English (Universal)</option>
                                        <option value="sw" <?php echo $user_settings['language'] == 'sw' ? 'selected' : ''; ?>>Swahili (Regional)</option>
                                        <option value="fr" <?php echo $user_settings['language'] == 'fr' ? 'selected' : ''; ?>>French (Academic)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Privacy Card -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0"><i class="fas fa-user-shield me-2 text-primary"></i> Privacy Controls</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-4">
                                    <label class="form-label h6">Profile Visibility</label>
                                    <div class="text-muted small mb-3">Control who can see your contact information when a match is found.</div>
                                    <select class="form-select auto-save" id="profile_visibility">
                                        <option value="public" <?php echo $user_settings['profile_visibility'] == 'public' ? 'selected' : ''; ?>>Public - Authorized staff can see contact details</option>
                                        <option value="private" <?php echo $user_settings['profile_visibility'] == 'private' ? 'selected' : ''; ?>>Private - Hidden until manual confirmation</option>
                                    </select>
                                </div>

                                <hr class="my-4">
                                
                                <h6 class="text-danger fw-bold mb-3">Danger Zone</h6>
                                <p class="text-muted small">Once you delete your account, there is no going back. Please be certain.</p>
                                <button class="btn btn-outline-danger" onclick="requestDeletion()">
                                    <i class="fas fa-trash-alt me-2"></i> Delete Account
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card shadow-sm sticky-top" style="top: 2rem; z-index: 100;">
                            <div class="card-body">
                                <div class="text-center py-3">
                                    <div class="bg-light rounded-circle d-inline-flex p-4 mb-3">
                                        <i class="fas fa-cloud-upload-alt fa-3x text-primary"></i>
                                    </div>
                                    <h5>Live Sync Active</h5>
                                    <p class="text-muted small">Your preferences are automatically synced to our servers as you modify them. No save button required.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const statusEl = document.getElementById('save-status');
    const autoSaveInputs = document.querySelectorAll('.auto-save');

    autoSaveInputs.forEach(input => {
        input.addEventListener('change', function() {
            saveSetting(this);
        });
    });

    function saveSetting(input) {
        let value = input.value;
        let settingId = input.name || input.id;

        // Handle checkboxes/switches specially
        if (input.type === 'checkbox') {
            value = input.checked;
        }

        // Visual feedback: Saving...
        statusEl.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving changes...';
        statusEl.classList.remove('text-success');
        statusEl.classList.add('text-muted');

        // Create FormData
        const formData = new FormData();
        formData.append('setting', settingId);
        formData.append('value', value);

        fetch('../ajax/update_settings.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Success feedback
                const now = new Date();
                const timeStr = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
                statusEl.innerHTML = '<i class="fas fa-check-circle me-1"></i> Saved at ' + timeStr;
                statusEl.classList.remove('text-muted');
                statusEl.classList.add('text-success');

                // If theme changed, apply immediately
                if (settingId === 'theme') {
                    document.documentElement.setAttribute('data-theme', value);
                }
            } else {
                statusEl.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> Error saving';
                statusEl.classList.add('text-danger');
                console.error('Settings save failed:', data.error);
            }
        })
        .catch(error => {
            statusEl.innerHTML = '<i class="fas fa-wifi-slash me-1"></i> Connection error';
            statusEl.classList.add('text-danger');
            console.error('Fetch error:', error);
        });
    }
});

function requestDeletion() {
    if (confirm('WARNING: This will permanently delete your account and all data. This action cannot be undone. Continue?')) {
        if (confirm('Are you absolutely sure? Type "DELETE" to confirm.')) {
            window.location.href = 'request_deletion.php';
        }
    }
}
</script>
<?php include '../includes/footer.php'; ?>