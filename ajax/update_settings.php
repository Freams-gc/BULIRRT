<?php
require_once dirname(__DIR__) . '/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $setting = sanitize($_POST['setting'] ?? '');
    $value = $_POST['value'] ?? '';

    // Map of allowed settings to their validation and update logic
    $allowed_settings = ['theme', 'email_notifications', 'sms_notifications', 'profile_visibility', 'language'];

    if (!in_array($setting, $allowed_settings)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Invalid setting']);
        exit();
    }

    // Sanitize values
    if ($setting === 'theme') {
        $value = in_array($value, ['light', 'dark']) ? $value : 'light';
        $_SESSION['theme'] = $value;
    } elseif (in_array($setting, ['email_notifications', 'sms_notifications'])) {
        $value = ($value === 'true' || $value === '1') ? 1 : 0;
    } elseif ($setting === 'profile_visibility') {
        $value = in_array($value, ['public', 'private']) ? $value : 'public';
    } elseif ($setting === 'language') {
        $value = in_array($value, ['en', 'fr', 'sw']) ? $value : 'en';
    }

    $conn = getDB();
    $stmt = $conn->prepare("UPDATE users SET $setting = ? WHERE user_id = ?");
    $stmt->bind_param("si", $value, $user_id);

    if ($stmt->execute()) {
        logAudit("Updated setting: $setting", 'users', $user_id);
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Database update failed']);
    }
    $stmt->close();
    exit();
}
?>
