<?php
require_once __DIR__ . '/../config.php';
requireRole(['admin']);

$page_title = 'Assign Roles';
$success = '';
$error = '';

$conn = getDB();

// Handle role assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_role'])) {
    $user_id = (int)$_POST['user_id'];
    $role = sanitize($_POST['role']);
    
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
    $stmt->bind_param("si", $role, $user_id);
    
    if ($stmt->execute()) {
        $success = "Role assigned successfully!";
        logAudit('Assigned role', 'users', $user_id, null, $role);
    } else {
        $error = "Failed to assign role.";
    }
}

// Get all users except admin
$users = getRecords("SELECT user_id, name, email, role FROM users WHERE role != 'admin' ORDER BY name");

$roles = [
    'student' => 'Student',
    'chairperson_res' => 'Chairperson (Resident)',
    'chairperson_nonres' => 'Chairperson (Non-Resident)',
    'dean' => 'Dean of Students'
];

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
                <h2 class="mb-4"><i class="fas fa-user-tag"></i> Assign Roles</h2>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">User Role Management</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Current Role</th>
                                        <th>Assign New Role</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($users as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td><?php echo getRoleName($user['role']); ?></td>
                                            <td>
                                                <form method="POST" action="" style="display: flex; gap: 10px;">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                    <select name="role" class="form-select form-select-sm" style="width: auto;">
                                                        <?php foreach($roles as $value => $label): ?>
                                                            <option value="<?php echo $value; ?>" <?php echo $user['role'] == $value ? 'selected' : ''; ?>>
                                                                <?php echo $label; ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" name="assign_role" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-save"></i> Assign
                                                    </button>
                                                </form>
                                            </td>
                                            <td>
                                                <?php if ($user['role'] == 'chairperson_res' || $user['role'] == 'chairperson_nonres'): ?>
                                                    <span class="badge bg-info">Operational Authority</span>
                                                <?php elseif ($user['role'] == 'dean'): ?>
                                                    <span class="badge bg-warning">Institutional Authority</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Role Descriptions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <strong>Student</strong>
                                <p class="text-muted small">Can report lost/found items and submit claims.</p>
                            </div>
                            <div class="col-md-3">
                                <strong>Chairperson (Resident)</strong>
                                <p class="text-muted small">Reviews claims for hostel residents, approves standard items.</p>
                            </div>
                            <div class="col-md-3">
                                <strong>Chairperson (Non-Resident)</strong>
                                <p class="text-muted small">Reviews claims for commuter students, approves standard items.</p>
                            </div>
                            <div class="col-md-3">
                                <strong>Dean of Students</strong>
                                <p class="text-muted small">Final authority for escalated cases and high-value items.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>