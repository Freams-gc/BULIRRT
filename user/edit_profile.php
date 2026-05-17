<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$error = '';
$success = '';
$page_title = 'Edit Profile';

$user = getUser();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $profile_pic_url = $user['profile_pic_url'];
    
    // Check if email already exists for another user
    $conn = getDB();
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    $stmt->bind_param("si", $email, $_SESSION['user_id']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $error = 'This email address is already in use by another account.';
    }
    
    // Handle Profile Picture Upload
    if (empty($error) && isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "../uploads/profile_pics/";
        $upload_res = uploadFile($_FILES['profile_pic'], $target_dir);
        
        if ($upload_res['success']) {
            // Delete old profile picture if it exists
            if ($profile_pic_url && file_exists(__DIR__ . '/../' . $profile_pic_url)) {
                unlink(__DIR__ . '/../' . $profile_pic_url);
            }
            $profile_pic_url = 'uploads/profile_pics/' . $upload_res['filename'];
        } else {
            $error = $upload_res['message'];
        }
    }
    
    if (empty($error)) {
        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, profile_pic_url = ? WHERE user_id = ?");
        $stmt->bind_param("ssssi", $name, $email, $phone, $profile_pic_url, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $success = 'Profile updated successfully!';
            logAudit('Updated profile', 'users', $_SESSION['user_id']);
            $user = getUser(); // Refresh user data
        } else {
            $error = 'Failed to update profile. Please try again.';
        }
        $stmt->close();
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
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h4 class="mb-0">Edit Profile</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-4 text-center">
                                <div class="mb-3">
                                    <?php if ($user['profile_pic_url'] && file_exists(__DIR__ . '/../' . $user['profile_pic_url'])): ?>
                                        <img src="<?php echo SITE_URL . $user['profile_pic_url']; ?>" class="rounded-circle shadow-sm" style="width: 120px; height: 120px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center mx-auto shadow-sm" style="width: 120px; height: 120px; font-size: 3rem; color: #667eea; font-weight: bold;">
                                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <label class="btn btn-outline-primary btn-sm mt-2">
                                    <i class="fas fa-camera"></i> Change Photo
                                    <input type="file" name="profile_pic" class="d-none" accept="image/*">
                                </label>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                            </div>
                            
                            <div class="d-flex gap-2 mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <a href="profile.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>