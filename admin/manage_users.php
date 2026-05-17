<?php
require_once '../config.php';
requireRole(['admin']);

$page_title = 'Manage Users';
$page_scripts = ['admin'];

$conn = getDB();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'suspend':
                $user_id = (int)$_POST['user_id'];
                $stmt = $conn->prepare("UPDATE users SET status = 'suspended' WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                if ($stmt->execute()) {
                    logAudit('Suspended user', 'users', $user_id);
                    $success = "User suspended successfully.";
                }
                $stmt->close();
                break;

            case 'activate':
                $user_id = (int)$_POST['user_id'];
                $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                if ($stmt->execute()) {
                    logAudit('Activated user', 'users', $user_id);
                    $success = "User activated successfully.";
                }
                $stmt->close();
                break;

            case 'delete':
                $user_id = (int)$_POST['user_id'];

                // Guard: never delete an admin
                $target = getRecord("SELECT role FROM users WHERE user_id = ?", "i", [$user_id]);
                if (!$target || $target['role'] === 'admin') {
                    $error = "You cannot delete an Administrator account.";
                    break;
                }

                // Since we've updated the DB schema to ON DELETE SET NULL,
                // we can safely delete the user. DB handles the rest.
                try {
                    $conn->execute_query("DELETE FROM users WHERE user_id = ?", [$user_id]);
                    logAudit("Deleted user account (Records preserved)", "users", $user_id);
                    $success = "User account deleted. All associated items and records have been preserved.";
                } catch (Exception $e) {
                    $error = "Failed to delete user: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get all users
$users = getRecords("SELECT * FROM users ORDER BY registration_date DESC");

// Stats
$total    = count($users);
$active   = count(array_filter($users, fn($u) => $u['status'] === 'active'));
$suspended = count(array_filter($users, fn($u) => $u['status'] === 'suspended'));
$students = count(array_filter($users, fn($u) => $u['role'] === 'student'));

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* ── Manage Users Premium Styles ──────────────────────────────────────── */
.mu-stat-card {
    background: var(--card-bg, #ffffff);
    border-radius: 16px;
    padding: 24px 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    transition: transform 0.2s, box-shadow 0.2s;
}
.mu-stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 30px rgba(0,0,0,0.09); }
.mu-stat-icon {
    width: 54px; height: 54px; border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem; flex-shrink: 0;
}
.mu-stat-icon.blue  { background: rgba(52,152,219,0.12); color: #3498db; }
.mu-stat-icon.green { background: rgba(46,204,113,0.12); color: #2ecc71; }
.mu-stat-icon.red   { background: rgba(231,76,60,0.12);  color: #e74c3c; }
.mu-stat-icon.purple{ background: rgba(155,89,182,0.12); color: #9b59b6; }
.mu-stat-value { font-size: 1.8rem; font-weight: 800; line-height: 1; margin-bottom: 2px; }
.mu-stat-label { font-size: 0.8rem; color: #95a5a6; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }

/* Table Card */
.mu-table-card {
    background: var(--card-bg, #ffffff);
    border-radius: 20px;
    border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 4px 24px rgba(0,0,0,0.06);
    overflow: hidden;
}
.mu-table-header {
    padding: 20px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid rgba(0,0,0,0.06);
    flex-wrap: wrap;
    gap: 12px;
}
.mu-search-wrap {
    position: relative;
    min-width: 260px;
}
.mu-search-wrap i {
    position: absolute; left: 14px; top: 50%;
    transform: translateY(-50%); color: #bdc3c7;
}
.mu-search {
    width: 100%; padding: 10px 14px 10px 40px;
    border-radius: 12px; border: 1px solid rgba(0,0,0,0.1);
    background: #f8f9fa; font-size: 0.9rem; outline: none;
    transition: all 0.2s;
}
.mu-search:focus { background: white; border-color: var(--primary-color); box-shadow: 0 0 0 4px rgba(52,152,219,0.1); }

/* Table Styles */
.mu-table { width: 100%; border-collapse: collapse; }
.mu-table thead th {
    padding: 12px 16px;
    background: #f8f9fa;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #7f8c8d;
    border-bottom: 1px solid rgba(0,0,0,0.06);
    white-space: nowrap;
}
.mu-table tbody tr {
    border-bottom: 1px solid rgba(0,0,0,0.04);
    transition: background 0.15s;
}
.mu-table tbody tr:hover { background: rgba(52,152,219,0.03); }
.mu-table tbody tr:last-child { border-bottom: none; }
.mu-table td { padding: 14px 16px; vertical-align: middle; font-size: 0.9rem; }

/* User Avatar */
.mu-avatar {
    width: 38px; height: 38px; border-radius: 12px;
    display: inline-flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 0.95rem; color: white;
    margin-right: 10px; flex-shrink: 0;
}
.mu-user-cell { display: flex; align-items: center; }
.mu-user-name { font-weight: 600; font-size: 0.92rem; color: #2c3e50; }
.mu-user-email { font-size: 0.78rem; color: #95a5a6; }

/* Role Badges */
.role-badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px; border-radius: 8px;
    font-size: 0.73rem; font-weight: 700; letter-spacing: 0.3px;
}
.role-admin      { background: rgba(231,76,60,0.1);   color: #c0392b; }
.role-dean       { background: rgba(243,156,18,0.1);  color: #d68910; }
.role-chairperson{ background: rgba(52,152,219,0.1);  color: #2471a3; }
.role-student    { background: rgba(46,204,113,0.1);  color: #1e8449; }

/* Status Badges */
.status-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 10px; border-radius: 20px;
    font-size: 0.73rem; font-weight: 700;
}
.status-active    { background: rgba(46,204,113,0.1); color: #1e8449; }
.status-suspended { background: rgba(231,76,60,0.1);  color: #c0392b; }
.status-dot { width: 6px; height: 6px; border-radius: 50%; }
.status-active .status-dot    { background: #2ecc71; }
.status-suspended .status-dot { background: #e74c3c; }

/* Action Buttons */
.mu-actions { display: flex; gap: 6px; align-items: center; }
.mu-btn {
    width: 32px; height: 32px; border-radius: 8px;
    border: none; display: inline-flex; align-items: center;
    justify-content: center; font-size: 0.8rem;
    cursor: pointer; transition: all 0.2s; position: relative;
}
.mu-btn:hover { transform: scale(1.1); }
.mu-btn-edit    { background: rgba(243,156,18,0.12); color: #d68910; }
.mu-btn-suspend { background: rgba(231,76,60,0.12);  color: #c0392b; }
.mu-btn-activate{ background: rgba(46,204,113,0.12); color: #1e8449; }
.mu-btn-delete  { background: rgba(192,57,43,0.12);  color: #922b21; }
.mu-btn:hover::after {
    content: attr(data-tip);
    position: absolute; bottom: calc(100% + 8px); left: 50%;
    transform: translateX(-50%);
    background: #2c3e50; color: white;
    font-size: 0.7rem; padding: 4px 8px; border-radius: 6px;
    white-space: nowrap; pointer-events: none; z-index: 10;
}

/* Filter Pills */
.filter-pill {
    padding: 5px 14px; border-radius: 20px; font-size: 0.8rem;
    font-weight: 600; border: 1px solid transparent;
    cursor: pointer; transition: all 0.2s;
}
.filter-pill.active, .filter-pill:hover {
    background: var(--primary-color); color: white; border-color: var(--primary-color);
}
.filter-pill:not(.active) { background: #f1f3f5; color: #7f8c8d; border-color: #e9ecef; }

/* Empty State */
.mu-empty { text-align: center; padding: 60px 20px; color: #bdc3c7; }
.mu-empty i { font-size: 3.5rem; margin-bottom: 16px; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">

                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1"><i class="fas fa-users me-2 text-primary"></i>Manage Users</h2>
                        <p class="text-muted mb-0 small">Oversee and manage all registered accounts on the platform.</p>
                    </div>
                    <a href="add_user.php" class="btn btn-primary rounded-pill px-4 shadow-sm">
                        <i class="fas fa-user-plus me-2"></i>Add New User
                    </a>
                </div>

                <!-- Alerts -->
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Stats Row -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="mu-stat-card">
                            <div class="mu-stat-icon blue"><i class="fas fa-users"></i></div>
                            <div>
                                <div class="mu-stat-value"><?php echo $total; ?></div>
                                <div class="mu-stat-label">Total Users</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="mu-stat-card">
                            <div class="mu-stat-icon green"><i class="fas fa-user-check"></i></div>
                            <div>
                                <div class="mu-stat-value"><?php echo $active; ?></div>
                                <div class="mu-stat-label">Active</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="mu-stat-card">
                            <div class="mu-stat-icon red"><i class="fas fa-user-slash"></i></div>
                            <div>
                                <div class="mu-stat-value"><?php echo $suspended; ?></div>
                                <div class="mu-stat-label">Suspended</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="mu-stat-card">
                            <div class="mu-stat-icon purple"><i class="fas fa-user-graduate"></i></div>
                            <div>
                                <div class="mu-stat-value"><?php echo $students; ?></div>
                                <div class="mu-stat-label">Students</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Table Card -->
                <div class="mu-table-card">
                    <div class="mu-table-header">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold">All Users</span>
                            <span class="badge bg-primary rounded-pill"><?php echo $total; ?></span>
                        </div>
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <!-- Filter Pills -->
                            <div class="d-flex gap-2" id="filterPills">
                                <button class="filter-pill active" data-filter="all">All</button>
                                <button class="filter-pill" data-filter="student">Students</button>
                                <button class="filter-pill" data-filter="chairperson">Chairpersons</button>
                                <button class="filter-pill" data-filter="dean">Dean</button>
                                <button class="filter-pill" data-filter="admin">Admin</button>
                            </div>
                            <!-- Search -->
                            <div class="mu-search-wrap">
                                <i class="fas fa-search"></i>
                                <input type="text" id="userSearch" class="mu-search" placeholder="Search users…">
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="mu-table" id="usersTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>User</th>
                                    <th>Phone</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Registered</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="usersBody">
                                <?php if (count($users) > 0): ?>
                                    <?php foreach($users as $i => $user):
                                        $initials = strtoupper(substr($user['name'] ?? 'U', 0, 1));
                                        $hue = crc32($user['name'] ?? '') % 360;
                                        $avatar_bg = "hsl($hue, 55%, 48%)";
                                        // Role class
                                        $role_class = 'role-student';
                                        $role_icon  = 'fa-user-graduate';
                                        if ($user['role'] === 'admin')             { $role_class = 'role-admin';       $role_icon = 'fa-shield-alt'; }
                                        elseif ($user['role'] === 'dean')          { $role_class = 'role-dean';        $role_icon = 'fa-user-tie'; }
                                        elseif (str_starts_with($user['role'], 'chairperson')) { $role_class = 'role-chairperson'; $role_icon = 'fa-user-shield'; }
                                        // Filter key for JS
                                        $filter_key = 'student';
                                        if ($user['role'] === 'admin')             $filter_key = 'admin';
                                        elseif ($user['role'] === 'dean')          $filter_key = 'dean';
                                        elseif (str_starts_with($user['role'], 'chairperson')) $filter_key = 'chairperson';
                                    ?>
                                    <tr data-role="<?php echo $filter_key; ?>" data-name="<?php echo strtolower($user['name'] ?? ''); ?>" data-email="<?php echo strtolower($user['email'] ?? ''); ?>">
                                        <td class="text-muted small"><?php echo $i + 1; ?></td>
                                        <td>
                                            <div class="mu-user-cell">
                                                <div class="mu-avatar" style="background: <?php echo $avatar_bg; ?>"><?php echo $initials; ?></div>
                                                <div>
                                                    <div class="mu-user-name"><?php echo htmlspecialchars($user['name'] ?? ''); ?></div>
                                                    <div class="mu-user-email"><?php echo htmlspecialchars($user['email'] ?? ''); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-muted"><?php echo htmlspecialchars($user['phone'] ?? '—'); ?></td>
                                        <td>
                                            <span class="role-badge <?php echo $role_class; ?>">
                                                <i class="fas <?php echo $role_icon; ?>"></i>
                                                <?php echo getRoleName($user['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php $sc = $user['status'] === 'active' ? 'status-active' : 'status-suspended'; ?>
                                            <span class="status-badge <?php echo $sc; ?>">
                                                <span class="status-dot"></span>
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-muted small"><?php echo formatDate($user['registration_date']); ?></td>
                                        <td>
                                            <div class="mu-actions">
                                                <!-- Edit -->
                                                <a href="edit_user.php?id=<?php echo $user['user_id']; ?>" class="mu-btn mu-btn-edit" data-tip="Edit User">
                                                    <i class="fas fa-pen"></i>
                                                </a>

                                                <?php if ($user['role'] !== 'admin'): ?>
                                                    <!-- Suspend / Activate -->
                                                    <?php if ($user['status'] === 'active'): ?>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="action" value="suspend">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                            <button type="submit" class="mu-btn mu-btn-suspend" data-tip="Suspend User" onclick="return confirm('Suspend this user?')">
                                                                <i class="fas fa-ban"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="action" value="activate">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                            <button type="submit" class="mu-btn mu-btn-activate" data-tip="Activate User" onclick="return confirm('Activate this user?')">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <!-- Delete -->
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                        <button type="submit" class="mu-btn mu-btn-delete" data-tip="Delete User" onclick="return confirm('Permanently delete this user? This cannot be undone.')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted small ms-1" title="Protected account"><i class="fas fa-lock"></i></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="mu-empty">
                                                <i class="fas fa-users-slash d-block"></i>
                                                <h5>No users found</h5>
                                                <p class="small">Add the first user to get started.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Table Footer -->
                    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center small text-muted">
                        <span id="rowCount"><?php echo $total; ?> users</span>
                        <span>Sorted by registration date (newest first)</span>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Live search
const searchInput = document.getElementById('userSearch');
const rows = document.querySelectorAll('#usersBody tr[data-name]');

searchInput.addEventListener('input', function() {
    filterTable();
});

// Filter pills
const pills = document.querySelectorAll('.filter-pill');
let activeFilter = 'all';

pills.forEach(pill => {
    pill.addEventListener('click', function() {
        pills.forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        activeFilter = this.dataset.filter;
        filterTable();
    });
});

function filterTable() {
    const term = searchInput.value.toLowerCase();
    let visible = 0;
    rows.forEach(row => {
        const name  = row.dataset.name  || '';
        const email = row.dataset.email || '';
        const role  = row.dataset.role  || '';
        const matchesSearch = name.includes(term) || email.includes(term);
        const matchesFilter = activeFilter === 'all' || role === activeFilter;
        const show = matchesSearch && matchesFilter;
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('rowCount').textContent = visible + ' user' + (visible !== 1 ? 's' : '');
}
</script>

<?php include '../includes/footer.php'; ?>