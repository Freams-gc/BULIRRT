<?php
require_once __DIR__ . '/../config.php';
requireRole(['admin']);

$page_title = 'Add New User';
$success = '';
$error = '';

$conn = getDB();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name   = sanitize($_POST['name']);
    $email  = sanitize($_POST['email']);
    $phone  = sanitize($_POST['phone']);
    $role   = sanitize($_POST['role']);
    $status = sanitize($_POST['status']);
    $password = $_POST['password'];

    $existing = getRecord("SELECT user_id FROM users WHERE email = ?", "s", [$email]);
    if ($existing) {
        $error = "A user with this email already exists.";
    } elseif (empty($name) || empty($email) || empty($password)) {
        $error = "Name, email, and password are required.";
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, phone, role, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $name, $email, $password_hash, $phone, $role, $status);
        if ($stmt->execute()) {
            $success = "User <strong>" . htmlspecialchars($name) . "</strong> was created successfully.";
            logAudit('Created new user', 'users', $conn->insert_id);
        } else {
            $error = "Failed to create user. Please try again.";
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<style>
/* ── Add User Premium Form ────────────────────────────────────────────── */
.au-wrapper {
    max-width: 820px;
    margin: 0 auto;
}
.au-card {
    background: var(--card-bg, #fff);
    border-radius: 20px;
    border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 8px 32px rgba(0,0,0,0.07);
    overflow: hidden;
}
.au-card-header {
    padding: 28px 32px 24px;
    background: #2c3e50;
    color: white;
}
.au-card-header h4 { font-weight: 700; margin: 0; font-size: 1.25rem; }
.au-card-header p  { margin: 6px 0 0; opacity: 0.7; font-size: 0.88rem; }
.au-card-body { padding: 32px; }

.au-field-group {
    margin-bottom: 22px;
}
.au-label {
    display: block;
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #7f8c8d;
    margin-bottom: 7px;
}
.au-label .req { color: #e74c3c; margin-left: 2px; }
.au-control {
    width: 100%;
    padding: 11px 14px;
    border: 1px solid rgba(0,0,0,0.12);
    border-radius: 10px;
    font-size: 0.93rem;
    transition: border-color 0.2s, box-shadow 0.2s;
    background: #fdfdfd;
    outline: none;
}
.au-control:focus {
    border-color: var(--primary-color, #3498db);
    box-shadow: 0 0 0 4px rgba(52,152,219,0.1);
}
.au-hint { font-size: 0.76rem; color: #aab; margin-top: 5px; }

/* Role Selector Cards */
.role-selector { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; }
.role-option { display: none; }
.role-card {
    border: 2px solid rgba(0,0,0,0.08);
    border-radius: 12px;
    padding: 14px 10px;
    cursor: pointer;
    text-align: center;
    transition: all 0.2s;
    background: #fafafa;
    user-select: none;
}
.role-card:hover { border-color: var(--primary-color, #3498db); background: rgba(52,152,219,0.04); }
.role-card i { font-size: 1.5rem; margin-bottom: 6px; display: block; }
.role-card span { font-size: 0.78rem; font-weight: 600; color: #555; }
.role-option:checked + .role-card {
    border-color: var(--primary-color, #3498db);
    background: rgba(52,152,219,0.08);
    box-shadow: 0 0 0 3px rgba(52,152,219,0.15);
}
.role-option:checked + .role-card span { color: var(--primary-color, #3498db); }
.role-student   i { color: #2ecc71; }
.role-chair-res i { color: #3498db; }
.role-chair-non i { color: #3d85c8; }
.role-dean      i { color: #f39c12; }
.role-admin     i { color: #e74c3c; }

/* Status Toggle */
.status-toggle { display: flex; gap: 10px; }
.status-opt { display: none; }
.status-card {
    flex: 1; border: 2px solid rgba(0,0,0,0.08); border-radius: 10px;
    padding: 10px 14px; cursor: pointer; text-align: center; transition: all 0.2s;
    font-size: 0.84rem; font-weight: 600; color: #7f8c8d; background: #fafafa;
}
.status-opt:checked + .status-card { border-color: currentColor; }
.status-active-card  { color: #1e8449; }
.status-suspend-card { color: #c0392b; }
.status-opt:checked + .status-active-card  { background: rgba(46,204,113,0.1); border-color: #2ecc71; }
.status-opt:checked + .status-suspend-card { background: rgba(231,76,60,0.1);  border-color: #e74c3c; }

/* Divider */
.au-divider { border: none; border-top: 1px solid rgba(0,0,0,0.06); margin: 24px 0; }

/* Submit */
.au-submit {
    display: flex; gap: 12px; align-items: center; justify-content: flex-end; flex-wrap: wrap;
}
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
                        <li class="breadcrumb-item active">Add New User</li>
                    </ol>
                </nav>

                <div class="au-wrapper">

                    <!-- Alerts -->
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            <a href="manage_users.php" class="btn btn-sm btn-outline-success ms-3">View All Users</a>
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
                        <!-- Card Header -->
                        <div class="au-card-header">
                            <h4><i class="fas fa-user-plus me-2"></i>Create New User Account</h4>
                            <p>Fill in the details below. The user can update their profile after logging in.</p>
                        </div>

                        <div class="au-card-body">
                            <form method="POST" action="" id="addUserForm">

                                <!-- Name & Email -->
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <div class="au-field-group">
                                            <label class="au-label"><i class="fas fa-user me-1"></i>Full Name<span class="req">*</span></label>
                                            <input type="text" class="au-control" name="name" required placeholder="e.g. John Doe" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="au-field-group">
                                            <label class="au-label"><i class="fas fa-envelope me-1"></i>Email Address<span class="req">*</span></label>
                                            <input type="email" class="au-control" name="email" required placeholder="name@busitema.ac.ug" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <!-- Phone & Password -->
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <div class="au-field-group">
                                            <label class="au-label"><i class="fas fa-phone me-1"></i>Phone Number</label>
                                            <input type="text" class="au-control" name="phone" placeholder="e.g. 07XXXXXXXX" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="au-field-group">
                                            <label class="au-label"><i class="fas fa-key me-1"></i>Initial Password<span class="req">*</span></label>
                                            <input type="text" class="au-control" name="password" required value="User@123">
                                            <div class="au-hint"><i class="fas fa-info-circle me-1"></i>Default is <strong>User@123</strong>. The user should change this after first login.</div>
                                        </div>
                                    </div>
                                </div>

                                <hr class="au-divider">

                                <!-- Role -->
                                <div class="au-field-group">
                                    <label class="au-label"><i class="fas fa-user-shield me-1"></i>System Role<span class="req">*</span></label>
                                    <div class="role-selector">
                                        <label>
                                            <input type="radio" name="role" value="student" class="role-option" checked>
                                            <div class="role-card role-student">
                                                <i class="fas fa-user-graduate"></i>
                                                <span>Student</span>
                                            </div>
                                        </label>
                                        <label>
                                            <input type="radio" name="role" value="chairperson_res" class="role-option">
                                            <div class="role-card role-chair-res">
                                                <i class="fas fa-user-shield"></i>
                                                <span>Chairperson (Res.)</span>
                                            </div>
                                        </label>
                                        <label>
                                            <input type="radio" name="role" value="chairperson_nonres" class="role-option">
                                            <div class="role-card role-chair-non">
                                                <i class="fas fa-user-shield"></i>
                                                <span>Chairperson (Non-Res.)</span>
                                            </div>
                                        </label>
                                        <label>
                                            <input type="radio" name="role" value="dean" class="role-option">
                                            <div class="role-card role-dean">
                                                <i class="fas fa-user-tie"></i>
                                                <span>Dean of Students</span>
                                            </div>
                                        </label>
                                        <label>
                                            <input type="radio" name="role" value="admin" class="role-option">
                                            <div class="role-card role-admin">
                                                <i class="fas fa-shield-alt"></i>
                                                <span>Administrator</span>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                <!-- Status -->
                                <div class="au-field-group mt-3">
                                    <label class="au-label"><i class="fas fa-toggle-on me-1"></i>Account Status<span class="req">*</span></label>
                                    <div class="status-toggle">
                                        <label style="flex:1">
                                            <input type="radio" name="status" value="active" class="status-opt" checked>
                                            <div class="status-card status-active-card"><i class="fas fa-check-circle me-2"></i>Active</div>
                                        </label>
                                        <label style="flex:1">
                                            <input type="radio" name="status" value="suspended" class="status-opt">
                                            <div class="status-card status-suspend-card"><i class="fas fa-ban me-2"></i>Suspended</div>
                                        </label>
                                    </div>
                                </div>

                                <hr class="au-divider">

                                <!-- Actions -->
                                <div class="au-submit">
                                    <a href="manage_users.php" class="btn btn-outline-secondary rounded-pill px-4">
                                        <i class="fas fa-arrow-left me-2"></i>Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm">
                                        <i class="fas fa-user-plus me-2"></i>Create User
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
