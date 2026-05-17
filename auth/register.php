<?php
require_once '../config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = 'student'; 
    $residence_type = sanitize($_POST['residence_type'] ?? 'non_resident');
    
    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = 'All fields are required';
    } elseif (!str_ends_with($email, '@busitema.ac.ug')) {
        $error = 'Restricted to @busitema.ac.ug emails';
    } elseif ($password != $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $conn = getDB();
        
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Email already registered';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password_hash, role, residence_type) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $name, $email, $phone, $password_hash, $role, $residence_type);
            
            if ($stmt->execute()) {
                $success = 'Portal access granted! Please sign in.';
                logAudit('User registered', 'users', $conn->insert_id);
            } else {
                $error = 'System error. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join the Community | Busitema Recovery</title>
    <!-- Include font-awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Main Style -->
    <link rel="shortcut icon" href="../assets/img/Busitema Uni319781743.original.png?v=1.1" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/landing.css?v=1.1">
    <style>
        .reg-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 640px) {
            .reg-grid { grid-template-columns: 1fr; }
        }
        .comp-card-wide {
            max-width: 700px;
        }
    </style>
</head>
<body class="landing-page">
    <div class="landing-bg" style="background: url('../assets/img/busitema 01.png') no-repeat center center fixed; background-size: cover;"></div>

    <a href="../index.php" class="back-home" id="btn-back-home">
        <i class="fa-solid fa-arrow-left"></i> Home
    </a>

    <div class="auth-container">
        <div class="glass comp-card comp-card-wide" id="register-card">
            <div class="auth-header">
                <img src="../assets/img/Busitema Uni319781743.original.png" alt="Logo" width="55">
                <h2>Begin Journey</h2>
                <p>Register to start your recovery process at Busitema</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-auth" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; padding: 15px; border-radius: 12px; margin-bottom: 25px; font-size: 0.85rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-auth" style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #34d399; padding: 25px; border-radius: 12px; margin-bottom: 25px; text-align: center; display: block;">
                    <i class="fa-solid fa-circle-check" style="font-size: 2rem; margin-bottom: 15px; display: block;"></i>
                    <h5 style="margin-bottom: 10px;">Account Verified!</h5>
                    <p style="font-size: 0.9rem; margin-bottom: 20px;"><?php echo $success; ?></p>
                    <a href="login.php" class="btn-primary-glow" style="display: inline-block; padding: 10px 30px; font-size: 0.9rem; text-decoration: none;">Sign In Now</a>
                </div>
            <?php else: ?>
                <form method="POST" action="" class="auth-form">
                    <div class="reg-grid">
                        <div class="form-group">
                            <label class="auth-label">Full Name</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-user-gear"></i>
                                <input type="text" class="auth-control" name="name" required placeholder="name">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="auth-label">University Email</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-envelope"></i>
                                <input type="email" class="auth-control" name="email" required placeholder="example@busitema.ac.ug">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="auth-label">Phone Contact</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-phone"></i>
                                <input type="tel" class="auth-control" name="phone" required placeholder="">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="auth-label">Residence Status</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-building-user"></i>
                                <select class="auth-control" name="residence_type" required style="padding-left: 50px;">
                                    <option value="non_resident">Non-Resident</option>
                                    <option value="resident">Resident (Hostel)</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="auth-label">Create Password</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" class="auth-control" name="password" required placeholder="••••••••">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="auth-label">Confirm Password</label>
                            <div class="input-wrap">
                                <i class="fa-solid fa-circle-check"></i>
                                <input type="password" class="auth-control" name="confirm_password" required placeholder="••••••••">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary-glow" style="width: 100%; height: 56px; border-radius: 16px; margin-top: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px;" id="register-submit">
                        <span>Initialize Account</span>
                        <i class="fa-solid fa-sparkles"></i>
                    </button>
                </form>
            <?php endif; ?>

            <div class="auth-footer">
                Already part of the community? <a href="login.php" id="link-to-login">Sign In</a>
            </div>
        </div>
    </div>
</body>
</html>