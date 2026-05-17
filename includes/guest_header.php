<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Busitema Recovery'; ?> | Busitema Recovery</title>
    <!-- Include font-awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Main Style -->
    <link rel="shortcut icon" href="<?php echo SITE_URL; ?>assets/img/Busitema Uni319781743.original.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/landing.css?v=1.1">
    <style>
        body { background-color: #f8f9fa !important; }
        .guest-nav {
            background: #ffffff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            padding: 15px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .guest-nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #0f172a;
            font-weight: 800;
            font-family: 'Outfit', sans-serif;
            font-size: 1.4rem;
        }
        .guest-nav-brand img { width: 35px; height: auto; }
        .guest-nav-links { display: flex; align-items: center; gap: 20px; }
        .guest-nav-links a { text-decoration: none; color: #475569; font-weight: 600; font-size: 0.95rem; }
        .guest-nav-links a:hover { color: #3b82f6; }
        .btn-guest-login {
            background: #3b82f6;
            color: #ffffff !important;
            padding: 8px 20px;
            border-radius: 99px;
            transition: all 0.2s;
        }
        .btn-guest-login:hover { background: #2563eb; transform: translateY(-2px); }
    </style>
</head>
<body>
    <nav class="guest-nav">
        <a href="<?php echo SITE_URL; ?>index.php" class="guest-nav-brand">
            <img src="<?php echo SITE_URL; ?>assets/img/Busitema Uni319781743.original.png" alt="Logo">
            <span>BULIRRT</span>
        </a>
        <div class="guest-nav-links">
            <a href="<?php echo SITE_URL; ?>index.php"><i class="fas fa-home me-1"></i> Home</a>
            <a href="<?php echo SITE_URL; ?>auth/login.php" class="btn-guest-login"><i class="fas fa-sign-in-alt me-1"></i> Log In</a>
        </div>
    </nav>
