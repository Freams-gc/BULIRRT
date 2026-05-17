<?php
// config.php
// Main configuration file

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();



// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lost_items_system');

// Site configuration
define('SITE_NAME', 'Busitema University Lost Item Reporting and Recovery Tool');
// Adjust SITE_URL to your current workspace path (folder name may include space)
define('SITE_URL', 'http://localhost/recovery%20tool/');

// Upload configuration
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Include helper functions, including DB helper functions
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Auto-migration check (Run once per session or periodically)
if (!isset($_SESSION['schema_verified'])) {
    $conn = getDB();
    // Check if profile_pic_url exists
    $res = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_pic_url'");
    if ($res->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN profile_pic_url VARCHAR(500) AFTER status");
    }
    // Check if theme exists
    $res = $conn->query("SHOW COLUMNS FROM users LIKE 'theme'");
    if ($res->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN theme VARCHAR(20) DEFAULT 'light' AFTER profile_pic_url");
    }
    // Ensure found_items has full proposal status flow
    $res = $conn->query("SHOW COLUMNS FROM found_items LIKE 'status'");
    $row = $res->fetch_assoc();
    if ($row && strpos($row['Type'], 'approved_for_release') === false) {
        $conn->query("ALTER TABLE found_items MODIFY COLUMN status ENUM('pending_review','under_investigation','matched','claim_verification_required','approved_for_release','claimed','returned','archived') DEFAULT 'pending_review'");
    }
    // Ensure lost_items has full proposal status flow
    $res = $conn->query("SHOW COLUMNS FROM lost_items LIKE 'status'");
    $row = $res->fetch_assoc();
    if ($row && strpos($row['Type'], 'approved_for_release') === false) {
        $conn->query("ALTER TABLE lost_items MODIFY COLUMN status ENUM('pending','pending_review','under_investigation','matched','claim_verification_required','approved_for_release','returned','archived') DEFAULT 'pending'");
    }
    // Ensure claims has 'verified' status
    $res = $conn->query("SHOW COLUMNS FROM claims LIKE 'status'");
    $row = $res->fetch_assoc();
    if ($row && strpos($row['Type'], 'verified') === false) {
        $conn->query("ALTER TABLE claims MODIFY COLUMN status ENUM('pending','under_review','verified','claim_verification_required','approved','rejected','escalated') DEFAULT 'pending'");
    }
    $_SESSION['schema_verified'] = true;
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check user role
function hasRole($roles) {
    if (!isLoggedIn()) return false;
    if (!is_array($roles)) $roles = [$roles];
    return in_array($_SESSION['user_role'], $roles);
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . 'auth/login.php');
        exit();
    }
}

// Redirect if no required role
function requireRole($roles) {
    requireLogin();
    if (!hasRole($roles)) {
        header('Location: ' . SITE_URL . 'dashboard/dashboard.php');
        exit();
    }
}

// Get user data
function getUser($user_id = null) {
    $conn = getDB();
    $id = $user_id ?? $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();
    $stmt->close();
    
    // Ensure core keys exist to prevent warnings
    if ($userData) {
        $userData['profile_pic_url'] = $userData['profile_pic_url'] ?? null;
        $userData['theme'] = $userData['theme'] ?? 'light';
    }
    
    return $userData;
}

// Log audit action
function logAudit($action, $entity_type = null, $entity_id = null, $old_value = null, $new_value = null) {
    $conn = getDB();
    $user_id = $_SESSION['user_id'] ?? null;
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ississ", $user_id, $action, $entity_type, $entity_id, $old_value, $new_value);
    $stmt->execute();
    $stmt->close();
}

// Sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Get item category icon
function getCategoryIcon($category) {
    $icons = [
        'Book' => '📚',
        'Phone' => '📱',
        'Laptop' => '💻',
        'Wallet' => '👛',
        'ID' => '🪪',
        'Keys' => '🔑',
        'Clothing' => '👕',
        'Other' => '📦'
    ];
    return $icons[$category] ?? '📦';
}

// Get status badge class
function getStatusBadge($status) {
    $badges = [
        // Lost item statuses
        'pending'                     => ['color' => 'warning',   'icon' => 'fa-clock'],
        'pending_review'              => ['color' => 'warning',   'icon' => 'fa-hourglass-half'],
        'under_investigation'         => ['color' => 'info',      'icon' => 'fa-search'],
        'matched'                     => ['color' => 'primary',   'icon' => 'fa-link'],
        'claim_verification_required' => ['color' => 'warning',   'icon' => 'fa-user-check'],
        'approved_for_release'        => ['color' => 'success',   'icon' => 'fa-check-circle'],
        'returned'                    => ['color' => 'success',   'icon' => 'fa-hand-holding'],
        'archived'                    => ['color' => 'secondary', 'icon' => 'fa-archive'],
        // Found item statuses
        'claimed'                     => ['color' => 'info',      'icon' => 'fa-user-tag'],
        // Claim statuses
        'under_review'                => ['color' => 'info',      'icon' => 'fa-eye'],
        'verified'                    => ['color' => 'primary',   'icon' => 'fa-check-double'],
        'approved'                    => ['color' => 'success',   'icon' => 'fa-thumbs-up'],
        'rejected'                    => ['color' => 'danger',    'icon' => 'fa-times-circle'],
        'escalated'                   => ['color' => 'danger',    'icon' => 'fa-exclamation-triangle'],
        // Escalation statuses
        'pending_dean'                => ['color' => 'warning',   'icon' => 'fa-user-tie'],
        'resolved'                    => ['color' => 'success',   'icon' => 'fa-check'],
    ];
    $info  = $badges[$status] ?? ['color' => 'secondary', 'icon' => 'fa-question-circle'];
    $label = ucwords(str_replace('_', ' ', $status));
    return "<span class='badge badge-{$info['color']}'><i class='fas {$info['icon']} me-1'></i>{$label}</span>";
}

// Get current navigation section for sidebar active state
function getCurrentSection() {
    $path = $_SERVER['PHP_SELF'];
    $file = basename($path);
    
    // Map files to sections
    $mapping = [
        'dashboard.php' => 'dashboard.php',
        'dean_dashboard.php' => 'dean_dashboard.php',
        'admin_dashboard.php' => 'admin_dashboard.php',
        'chairperson_dashboard.php' => 'chairperson_dashboard.php',
        'report_lost.php' => 'report_lost.php',
        'report_found.php' => 'report_found.php',
        'search.php' => 'search.php',
        'view_item.php' => 'search.php', // Mapping view_item to search
        'my_items.php' => 'my_items.php',
        'my_claims.php' => 'my_claims.php',
        'view_claim.php' => 'my_claims.php',
        'messages.php' => 'messages.php',
        'profile.php' => 'profile.php',
        'edit_profile.php' => 'profile.php',
        'settings.php' => 'settings.php',
        'pending_reviews.php' => 'pending_reviews.php',
        'manage_users.php' => 'manage_users.php',
        'edit_user.php' => 'manage_users.php',
        'add_user.php' => 'manage_users.php',
        'escalated_claims.php' => 'escalated_claims.php',
        'view_escalation.php' => 'escalated_claims.php'
    ];
    
    return $mapping[$file] ?? $file;
}

// Initialize theme if not set
if (isLoggedIn() && !isset($_SESSION['theme'])) {
    $userData = getUser();
    $_SESSION['theme'] = (isset($userData['theme']) ? $userData['theme'] : 'light');
}
?>