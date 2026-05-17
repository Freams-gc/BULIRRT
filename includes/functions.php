<?php
// includes/functions.php - Helper functions

function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return $diff . ' seconds ago';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 2592000) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('M d, Y', $time);
    }
}

function uploadFile($file, $target_dir, $allowed_types = null) {
    if ($allowed_types === null) {
        $allowed_types = ALLOWED_EXTENSIONS;
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File too large'];
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_types)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $filename = time() . '_' . uniqid() . '.' . $ext;
    $target_file = $target_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $filename, 'path' => $target_file];
    }
    
    return ['success' => false, 'message' => 'Failed to save file'];
}

function sendNotification($user_id, $title, $message, $type = 'info') {
    $conn = getDB();
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $title, $message, $type);
    return $stmt->execute();
}

function getUnreadNotifications($user_id) {
    $conn = getDB();
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['count'];
}

function generateRandomString($length = 10) {
    return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/strlen($x)))), 1, $length);
}

function getRoleName($role) {
    $roles = [
        'student' => 'Student',
        'chairperson_res' => 'Chairperson (Resident)',
        'chairperson_nonres' => 'Chairperson (Non-Resident)',
        'dean' => 'Dean of Students',
        'admin' => 'System Administrator'
    ];
    return $roles[$role] ?? $role;
}

function sendSystemEmail($to, $subject, $message) {
    // Structural placeholder for email delivery.
    // In a production environment with SMTP configured, this can be swapped out for PHPMailer.
    $headers = "From: no-reply@busitema.ac.ug\r\n";
    $headers .= "Reply-To: no-reply@busitema.ac.ug\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    
    // Fallback/Simulated email delivery log for local testing
    error_log("Simulated Email Sent To: $to | Subject: $subject");
    
    // Attempt native mail()
    return @mail($to, $subject, $message, $headers);
}
?>
