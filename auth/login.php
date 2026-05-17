<?php
require_once '../config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (hasRole('admin')) {
        header('Location: ../dashboard/admin_dashboard.php');
    } else {
        header('Location: ../dashboard/dashboard.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    $conn = getDB();
    $stmt = $conn->prepare("SELECT user_id, name, email, password_hash, role, residence_type, status FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        if ($user['status'] == 'suspended') {
            $error = 'Your account has been suspended. Please contact the administrator.';
        } elseif (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['residence_type'] = $user['residence_type'];
            
            logAudit('User logged in', 'users', $user['user_id']);

            if ($user['role'] === 'admin') {
                header('Location: ../dashboard/admin_dashboard.php');
            } else {
                header('Location: ../dashboard/dashboard.php');
            }
            exit();
        } else {
            $error = 'Invalid email or password';
        }
    } else {
        $error = 'Invalid email or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Access | Busitema Recovery</title>
    <!-- Include font-awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Main Style -->
    <link rel="shortcut icon" href="../assets/img/Busitema Uni319781743.original.png?v=1.1" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/landing.css?v=1.1">
</head>
<body class="landing-page">
    <div class="landing-bg" style="background: url('../assets/img/busitema 01.png') no-repeat center center fixed; background-size: cover;"></div>

    <a href="../index.php" class="back-home" id="btn-back-home">
        <i class="fa-solid fa-arrow-left"></i> Home
    </a>

    <div class="auth-container">
        <div class="glass comp-card" id="login-card">
            <div class="auth-header">
                <img src="../assets/img/Busitema Uni319781743.original.png" alt="Logo" width="60">
                <h2>Welcome Back 
                    <span> to</span>
                    <p> BU ReTrace
                </h2>
                <p>Securely sign in to your university account</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-auth" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; padding: 15px; border-radius: 12px; margin-bottom: 25px; font-size: 0.85rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">
                <div class="form-group">
                    <label class="auth-label">University Email</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-envelope"></i>
                        <input type="email" class="auth-control" name="email" required placeholder="name@busitema.ac.ug" id="login-email">
                    </div>
                </div>

                <div class="form-group">
                    <label class="auth-label">Password</label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-shield-keyhole"></i>
                        <input type="password" class="auth-control" name="password" required placeholder="••••••••" id="login-password">
                    </div>
                </div>

                <button type="submit" class="btn-primary-glow" style="width: 100%; height: 56px; border-radius: 16px; margin-top: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px;" id="login-submit">
                    <span>Unlock Portal</span>
                    <i class="fa-solid fa-arrow-right-to-bracket"></i>
                </button>
            </form>

            <div class="auth-footer">
                New to the platform? <a href="register.php" id="link-to-register">Create Account</a>
            </div>
        </div>
    </div>
</body>
</html>