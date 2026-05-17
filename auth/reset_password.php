<?php
require_once __DIR__ . '/../config.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'dashboard/dashboard.php');
    exit();
}

$error = '';
$success = '';

$token = $_GET['token'] ?? '';
if (empty($token)) {
    header('Location: login.php');
    exit();
}

$conn = getDB();
$stmt = $conn->prepare("SELECT user_id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    // Optionally, we could show this in the UI later
    // but for now redirect or set error
    $error = 'The reset link is invalid or has expired. Please request a new one.';
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (strlen($password) < 6) {
        $error = 'Your new password must be at least 6 characters long.';
    } elseif ($password != $confirm_password) {
        $error = 'Confirmation password does not match.';
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE user_id = ?");
        $stmt->bind_param("si", $password_hash, $user['user_id']);
        
        if ($stmt->execute()) {
            $success = 'Credential updated! You can now access your account with the new password.';
            logAudit('Password reset completed', 'users', $user['user_id']);
        } else {
            $error = 'System was unable to update password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password | Busitema Recovery</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="../assets/img/Busitema Uni319781743.original.png" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/landing.css?v=1.1">
</head>
<body class="landing-page">
    <div class="landing-bg"></div>
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>

    <div class="auth-container">
        <div class="glass comp-card">
            <div class="auth-header">
                <img src="../assets/img/Busitema Uni319781743.original.png" alt="Logo" width="60">
                <h2>Security Update</h2>
                <p>Please establish a new secure password for your account</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-auth" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; padding: 15px; border-radius: 12px; margin-bottom: 25px; font-size: 0.85rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-auth" style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #34d399; padding: 25px; border-radius: 12px; margin-bottom: 25px; text-align: center; display: block;">
                    <i class="fa-solid fa-check-double" style="font-size: 2rem; margin-bottom: 15px; display: block;"></i>
                    <h5 style="margin-bottom: 10px;">Security Verified!</h5>
                    <p style="font-size: 0.9rem; margin-bottom: 20px;"><?php echo $success; ?></p>
                    <a href="login.php" class="btn-primary-glow" style="display: inline-block; padding: 10px 30px; font-size: 0.9rem; text-decoration: none;">Proceed to Sign In</a>
                </div>
            <?php else: ?>
                <?php if (!$user): ?>
                    <div class="text-center py-4">
                        <p class="text-secondary">Please return to the login page to request a valid link.</p>
                        <a href="login.php" class="btn-secondary mt-3" style="display: inline-block; padding: 10px 30px;">Return to Login</a>
                    </div>
                <?php else: ?>
                    <form method="POST" action="" class="auth-form">
                        <div class="form-group">
                            <label class="auth-label">New Secure Password</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-lock-open"></i>
                                <input type="password" class="auth-control" name="password" required placeholder="••••••••">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="auth-label">Confirm New Password</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-shield-check"></i>
                                <input type="password" class="auth-control" name="confirm_password" required placeholder="••••••••">
                            </div>
                        </div>

                        <button type="submit" class="btn-primary-glow" style="width: 100%; height: 56px; border-radius: 16px; margin-top: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px;">
                            <span>Confirm Reset</span>
                            <i class="fa-solid fa-save"></i>
                        </button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>

            <div class="auth-footer">
                Back to <a href="login.php">Sign In</a>
            </div>
        </div>
    </div>
</body>
</html>