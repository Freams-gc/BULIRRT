<?php
require_once '../config.php';
requireLogin();

$user = getUser();
$page_title = 'My Profile';
$page_scripts = ['profile'];

include '../includes/header.php';
include '../includes/navbar.php';
?>
<style>
    .profile-header {
        background: var(--primary-color);
        color: white;
        padding: 40px;
        border-radius: 20px;
        margin-bottom: 30px;
    }
    .profile-avatar {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        font-weight: bold;
        color: #667eea;
        margin-bottom: 20px;
    }
    .profile-card {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    .info-row {
        display: flex;
        padding: 12px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .info-label {
        width: 150px;
        font-weight: bold;
        color: #555;
    }
    .info-value {
        flex: 1;
        color: #333;
    }
</style>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>
        
        <div class="col-md-9 col-lg-10">
            <div class="p-4">
                <div class="profile-header text-center position-relative">
                    <div class="mx-auto mb-3">
                        <?php if ($user['profile_pic_url'] && file_exists(__DIR__ . '/../' . $user['profile_pic_url'])): ?>
                            <img src="<?php echo SITE_URL . $user['profile_pic_url']; ?>" class="rounded-circle border border-4 border-white shadow" style="width: 150px; height: 150px; object-fit: cover;">
                        <?php else: ?>
                            <div class="profile-avatar mx-auto shadow">
                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <h2><?php echo htmlspecialchars($user['name']); ?></h2>
                    <p class="mb-0"><?php echo getRoleName($user['role']); ?></p>
                    <p class="mb-0">Member since <?php echo formatDate($user['registration_date'], 'F Y'); ?></p>
                </div>
                
                <div class="profile-card">
                    <h4 class="mb-4">Personal Information</h4>
                    
                    <div class="info-row">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($user['name']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Phone Number</div>
                        <div class="info-value"><?php echo htmlspecialchars($user['phone']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Role</div>
                        <div class="info-value"><?php echo getRoleName($user['role']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Account Status</div>
                        <div class="info-value"><?php echo getStatusBadge($user['status']); ?></div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="edit_profile.php" class="btn btn-primary">
                            <i class="fas fa-edit"></i> Edit Profile
                        </a>
                        <a href="change_password.php" class="btn btn-warning">
                            <i class="fas fa-key"></i> Change Password
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>