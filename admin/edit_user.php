<?php
require_once __DIR__ . '/../config.php';
requireRole(['admin']);

$page_title = 'Edit User';
$success = '';
$error = '';

$conn = getDB();

if (!isset($_GET['id'])) {
    header('Location: manage_users.php');
    exit();
}

$user_id = (int)$_GET['id'];
$target_user = getRecord("SELECT * FROM users WHERE user_id = ?", "i", [$user_id]);

if (!$target_user) {
    header('Location: manage_users.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name   = sanitize($_POST['name']);
    $email  = sanitize($_POST['email']);
    $phone  = sanitize($_POST['phone']);
    $role   = sanitize($_POST['role']);
    $status = sanitize($_POST['status']);

    $existing = getRecord("SELECT user_id FROM users WHERE email = ? AND user_id != ?", "si", [$email, $user_id]);

    if ($existing) {
        $error = "This email is already in use by another user.";
    } elseif (empty($name) || empty($email)) {
        $error = "Name and email are required.";
    } elseif ($target_user['role'] == 'admin' && ($role != 'admin' || $status != 'active')) {
        $error = "You cannot downgrade or suspend the primary Administrator.";
    } else {
        $update_sql = "UPDATE users SET name=?, email=?, phone=?, role=?, status=? WHERE user_id=?";
        $params = [$name, $email, $phone, $role, $status, $user_id];
        $types  = "sssssi";

        if (!empty($_POST['password'])) {
            $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $update_sql = "UPDATE users SET name=?, email=?, phone=?, role=?, status=?, password_hash=? WHERE user_id=?";
            $params = [$name, $email, $phone, $role, $status, $password_hash, $user_id];
            $types  = "ssssssi";
        }

        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $success = "User <strong>" . htmlspecialchars($name) . "</strong> updated successfully.";
            logAudit('Updated user', 'users', $user_id);
            $target_user = getRecord("SELECT * FROM users WHERE user_id = ?", "i", [$user_id]);
        } else {
            $error = "Failed to update user. Please try again.";
        }
    }
}

$initials  = strtoupper(substr($target_user['name'] ?? 'U', 0, 1));
$hue       = crc32($target_user['name'] ?? '') % 360;
$avatar_bg = "hsl($hue, 55%, 48%)";

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<style>
/* Re-use au- styles from add_user for consistency */
.au-wrapper { max-width: 860px; margin: 0 auto; }
.au-card { background: var(--card-bg,#fff); border-radius: 20px; border: 1px solid rgba(0,0,0,0.06); box-shadow: 0 8px 32px rgba(0,0,0,0.07); overflow: hidden; }
.au-card-header { padding: 28px 32px 24px; background: #2c3e50; color: white; }
.au-card-header h4 { font-weight: 700; margin: 0; font-size: 1.2rem; }
.au-card-header p  { margin: 6px 0 0; opacity: 0.7; font-size: 0.86rem; }
.au-card-body { padding: 32px; }
.au-label { display: block; font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #7f8c8d; margin-bottom: 7px; }
.au-label .req { color: #e74c3c; margin-left: 2px; }
.au-control { width: 100%; padding: 11px 14px; border: 1px solid rgba(0,0,0,0.12); border-radius: 10px; font-size: 0.93rem; transition: border-color 0.2s, box-shadow 0.2s; background: #fdfdfd; outline: none; }
.au-control:focus { border-color: var(--primary-color,#3498db); box-shadow: 0 0 0 4px rgba(52,152,219,0.1); }
.au-hint { font-size: 0.76rem; color: #aab; margin-top: 5px; }
.au-divider { border: none; border-top: 1px solid rgba(0,0,0,0.06); margin: 24px 0; }
.au-submit { display: flex; gap: 12px; align-items: center; justify-content: flex-end; flex-wrap: wrap; }

/* User Preview Card */
.eu-preview {
    display: flex; align-items: center; gap: 16px;
    background: #f8f9fa; border-radius: 14px; padding: 16px 20px;
    margin-bottom: 28px; border: 1px solid rgba(0,0,0,0.05);
}
.eu-avatar {
    width: 52px; height: 52px; border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 1.3rem; color: white; flex-shrink: 0;
}
.eu-preview-name  { font-weight: 700; font-size: 1rem; color: #2c3e50; }
.eu-preview-email { font-size: 0.82rem; color: #95a5a6; }
.eu-preview-role  { font-size: 0.75rem; font-weight: 600; padding: 2px 10px; border-radius: 20px; margin-top: 4px; display: inline-block; }

/* Role Cards */
.role-selector { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; }
.role-option { display: none; }
.role-card { border: 2px solid rgba(0,0,0,0.08); border-radius: 12px; padding: 14px 10px; cursor: pointer; text-align: center; transition: all 0.2s; background: #fafafa; user-select: none; }
.role-card:hover { border-color: var(--primary-color,#3498db); background: rgba(52,152,219,.04); }
.role-card i { font-size: 1.5rem; margin-bottom: 6px; display: block; }
.role-card span { font-size: 0.78rem; font-weight: 600; color: #555; }
.role-option:checked + .role-card { border-color: var(--primary-color,#3498db); background: rgba(52,152,219,.08); box-shadow: 0 0 0 3px rgba(52,152,219,.15); }
.role-option:checked + .role-card span { color: var(--primary-color,#3498db); }
.role-student i   { color: #2ecc71; }
.role-chair-res i { color: #3498db; }
.role-chair-non i { color: #3d85c8; }
.role-dean i      { color: #f39c12; }
.role-admin i     { color: #e74c3c; }

/* Status Toggle */
.status-toggle { display: flex; gap: 10px; }
.status-opt { display: none; }
.status-card { flex: 1; border: 2px solid rgba(0,0,0,0.08); border-radius: 10px; padding: 10px 14px; cursor: pointer; text-align: center; transition: all 0.2s; font-size: 0.84rem; font-weight: 600; color: #7f8c8d; background: #fafafa; }
.status-active-card  { color: #1e8449; }
.status-suspend-card { color: #c0392b; }
.status-opt:checked + .status-active-card  { background: rgba(46,204,113,.1); border-color: #2ecc71; }
.status-opt:checked + .status-suspend-card { background: rgba(231,76,60,.1);  border-color: #e74c3c; }

/* Password field */
.pw-toggle-wrap { position: relative; }
.pw-toggle-wrap .au-control { padding-right: 44px; }
.pw-visibility-btn { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #aab; cursor: pointer; font-size: 0.9rem; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">

                <!-- Breadcrumb -->
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb small">
                        <li class="breadcrumb-item"><a href="manage_users.php" class="text-decoration-none"><i class="fas fa-users me-1"></i>Manage Users</a></li>
                        <li class="breadcrumb-item active">Edit User</li>
                    </ol>
                </nav>

                <div class="au-wrapper">

                    <!-- Alerts -->
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            <a href="manage_users.php" class="btn btn-sm btn-outline-success ms-3">Back to Users</a>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="au-card">
                        <!-- Header -->
                        <div class="au-card-header">
                            <h4><i class="fas fa-user-edit me-2"></i>Edit User Account</h4>
                            <p>Update the details for this account. Changes take effect immediately.</p>
                        </div>

                        <div class="au-card-body">

                            <!-- User Preview -->
                            <div class="eu-preview">
                                <div class="eu-avatar" style="background: <?php echo $avatar_bg; ?>"><?php echo $initials; ?></div>
                                <div>
                                    <div class="eu-preview-name"><?php echo htmlspecialchars($target_user['name'] ?? ''); ?></div>
                                    <div class="eu-preview-email"><?php echo htmlspecialchars($target_user['email'] ?? ''); ?></div>
                                    <span class="badge bg-secondary eu-preview-role"><?php echo getRoleName($target_user['role']); ?></span>
                                </div>
                                <div class="ms-auto text-end small text-muted">
                                    <div>ID: <strong>#<?php echo $target_user['user_id']; ?></strong></div>
                                    <div class="mt-1">Joined: <?php echo formatDate($target_user['registration_date']); ?></div>
                                </div>
                            </div>

                            <form method="POST" action="">

                                <!-- Name & Email -->
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label class="au-label"><i class="fas fa-user me-1"></i>Full Name<span class="req">*</span></label>
                                        <input type="text" class="au-control" name="name" required value="<?php echo htmlspecialchars($target_user['name'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="au-label"><i class="fas fa-envelope me-1"></i>Email Address<span class="req">*</span></label>
                                        <input type="email" class="au-control" name="email" required value="<?php echo htmlspecialchars($target_user['email'] ?? ''); ?>">
                                    </div>
                                </div>

                                <!-- Phone & Password -->
                                <div class="row g-4 mt-0">
                                    <div class="col-md-6">
                                        <label class="au-label"><i class="fas fa-phone me-1"></i>Phone Number</label>
                                        <input type="text" class="au-control" name="phone" value="<?php echo htmlspecialchars($target_user['phone'] ?? ''); ?>" placeholder="Optional">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="au-label"><i class="fas fa-key me-1"></i>Reset Password</label>
                                        <div class="pw-toggle-wrap">
                                            <input type="password" class="au-control" name="password" id="pwField" placeholder="Leave blank to keep current">
                                            <button type="button" class="pw-visibility-btn" onclick="togglePw()"><i class="fas fa-eye" id="pwIcon"></i></button>
                                        </div>
                                        <div class="au-hint"><i class="fas fa-info-circle me-1"></i>Only fill to reset this user's password.</div>
                                    </div>
                                </div>

                                <hr class="au-divider">

                                <!-- Role -->
                                <div class="mb-3">
                                    <label class="au-label"><i class="fas fa-user-shield me-1"></i>System Role<span class="req">*</span></label>
                                    <?php if ($target_user['role'] === 'admin'): ?>
                                        <div class="alert alert-warning rounded-3 small py-2 px-3">
                                            <i class="fas fa-lock me-1"></i> The primary Administrator's role cannot be changed.
                                        </div>
                                        <input type="hidden" name="role" value="admin">
                                    <?php else: ?>
                                    <div class="role-selector">
                                        <?php
                                        $roles = [
                                            ['student',           'fa-user-graduate',  'Student',                'role-student'],
                                            ['chairperson_res',   'fa-user-shield',    'Chairperson (Res.)',     'role-chair-res'],
                                            ['chairperson_nonres','fa-user-shield',    'Chairperson (Non-Res.)','role-chair-non'],
                                            ['dean',              'fa-user-tie',       'Dean of Students',      'role-dean'],
                                            ['admin',             'fa-shield-alt',     'Administrator',         'role-admin'],
                                        ];
                                        foreach ($roles as [$val, $icon, $label, $cls]): ?>
                                            <label>
                                                <input type="radio" name="role" value="<?php echo $val; ?>" class="role-option" <?php echo $target_user['role'] === $val ? 'checked' : ''; ?>>
                                                <div class="role-card <?php echo $cls; ?>">
                                                    <i class="fas <?php echo $icon; ?>"></i>
                                                    <span><?php echo $label; ?></span>
                                                </div>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Status -->
                                <div class="mb-3">
                                    <label class="au-label"><i class="fas fa-toggle-on me-1"></i>Account Status<span class="req">*</span></label>
                                    <?php if ($target_user['role'] === 'admin'): ?>
                                        <div class="au-hint"><i class="fas fa-lock me-1"></i>The primary Administrator cannot be suspended.</div>
                                        <input type="hidden" name="status" value="active">
                                    <?php else: ?>
                                    <div class="status-toggle">
                                        <label style="flex:1">
                                            <input type="radio" name="status" value="active" class="status-opt" <?php echo $target_user['status'] === 'active' ? 'checked' : ''; ?>>
                                            <div class="status-card status-active-card"><i class="fas fa-check-circle me-2"></i>Active</div>
                                        </label>
                                        <label style="flex:1">
                                            <input type="radio" name="status" value="suspended" class="status-opt" <?php echo $target_user['status'] === 'suspended' ? 'checked' : ''; ?>>
                                            <div class="status-card status-suspend-card"><i class="fas fa-ban me-2"></i>Suspended</div>
                                        </label>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <hr class="au-divider">

                                <div class="au-submit">
                                    <a href="manage_users.php" class="btn btn-outline-secondary rounded-pill px-4">
                                        <i class="fas fa-arrow-left me-2"></i>Cancel
                                    </a>
                                    <button type="submit" class="btn btn-warning rounded-pill px-5 shadow-sm fw-bold">
                                        <i class="fas fa-save me-2"></i>Save Changes
                                    </button>
                                </div>

                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePw() {
    const f = document.getElementById('pwField');
    const i = document.getElementById('pwIcon');
    if (f.type === 'password') {
        f.type = 'text';
        i.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        f.type = 'password';
        i.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

