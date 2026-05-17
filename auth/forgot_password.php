<?php
require_once '../config.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . 'dashboard/dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    
    $conn = getDB();
    $stmt = $conn->prepare("SELECT user_id, name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $token = generateRandomString(64);
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $token, $expires, $user['user_id']);
        $stmt->execute();
        
        $reset_link = SITE_URL . "auth/reset_password.php?token=" . $token;
        
        $subject = "Busitema Recovery Tool - Password Reset";
        $message = "<h3>Password Reset Request</h3>
                    <p>Hello {$user['name']},</p>
                    <p>You requested a password reset for your Busitema University Lost Item Recovery Tool account.</p>
                    <p>Click the link below to set a new password. This link will expire in 1 hour.</p>
                    <p><a href='{$reset_link}'>{$reset_link}</a></p>
                    <p>If you did not request this, please ignore this email.</p>";
                    
        sendSystemEmail($email, $subject, $message);
        
        $success = "Recovery instructions sent. Please check your email inbox.";
    } else {
        $error = "The provided email address was not found in our records.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recover Account | Busitema Recovery</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="../assets/img/Busitema Uni319781743.original.png" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/landing.css?v=1.1">
</head>
<body class="landing-page">
    <div class="landing-bg"></div>
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>

    <a href="login.php" class="back-home"><i class="fa-solid fa-arrow-left"></i> Login</a>

    <div class="auth-container">
        <div class="glass comp-card">
            <div class="auth-header">
                <img src="../assets/img/Busitema Uni319781743.original.png" alt="Logo" width="60">
                <h2>Account Recovery</h2>
                <p>Enter your university email to receive reset instructions</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-auth" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; padding: 15px; border-radius: 12px; margin-bottom: 25px; font-size: 0.85rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-auth" style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #34d399; padding: 25px; border-radius: 12px; margin-bottom: 25px; text-align: center; display: block;">
                    <i class="fa-solid fa-paper-plane" style="font-size: 2rem; margin-bottom: 15px; display: block;"></i>
                    <h5 style="margin-bottom: 10px;">Check your email</h5>
                    <p style="font-size: 0.9rem; margin-bottom: 0;"><?php echo $success; ?></p>
                </div>
            <?php else: ?>
                <form method="POST" action="" class="auth-form">
                    <div class="form-group">
                        <label class="auth-label">Registered Email</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-envelope"></i>
                            <input type="email" class="auth-control" name="email" required placeholder="name@busitema.ac.ug">
                        </div>
                    </div>

                    <button type="submit" class="btn-primary-glow" style="width: 100%; height: 56px; border-radius: 16px; margin-top: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px;">
                        <span>Send Instructions</span>
                        <i class="fa-solid fa-share-all"></i>
                    </button>
                </form>
            <?php endif; ?>

            <div class="auth-footer">
                Remembered your password? <a href="login.php">Sign In</a>
            </div>
        </div>
    </div>
</body>
</html>