<?php
// index.php - Ultra-Premium Landing Page
require_once 'config.php';

// Redirect to dashboard if logged in
if (isLoggedIn()) {
    header('Location: dashboard/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Busitema University Recovery Portal - The elite platform for reporting and reclaiming lost belongings across campus.">
    <title>Busitema University | Lost Item Recovery Tool</title>
    <!-- Include font-awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Main Style -->
    <link rel="shortcut icon" href="assets/img/Busitema Uni319781743.original.png?v=1.1" type="image/x-icon">
    <link rel="stylesheet" href="assets/css/landing.css?v=1.1">
</head>
<body class="landing-page">
    <div class="landing-bg"></div>
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>

    <header>
        <nav class="landing-navbar" id="main-nav">
            <a href="index.php" class="landing-brand">
                <img src="assets/img/Busitema Uni319781743.original.png?v=1.1" alt="Busitema Logo">
                <span>BULIRRT</span>
            </a>
            <div class="landing-nav-links">
                <a href="#workflow">Workflow</a>
                <a href="#features">Features</a>
                <a href="auth/login.php">Log In</a>
                <a href="auth/register.php" class="btn-sign-in" id="nav-register">Join Platform</a>
            </div>
        </nav>
    </header>

    <main>
        <!-- ── Hero Section ────────────────────────────────────────────── -->
        <section class="hero-section" id="hero">
            <div class="hero-content">
                <div class="badge-new">
                    <i class="fa-solid fa-sparkles"></i> 
                    <span>Busitema University Lost Item Reporting and Recovery tool</span>
                </div>
                <h1 class="hero-title">
                    <span>Reclaim</span> your belongings.<br>
                    <span>Empower</span> our community.
                </h1>
                <p class="hero-subtitle">
                    The official high-fidelity portal for Busitema University. Report, search, and recover lost items with state-of-the-art verification.
                </p>
                <div class="hero-actions">
                    <a href="auth/register.php" class="btn-primary-glow" id="hero-get-started">Get Started</a>
                    <a href="search/search.php" class="btn-secondary" id="hero-browse">Browse Finds</a>
                </div>
            </div>
            
            <div class="hero-image-wrapper">
                <img src="assets/img/busitema 01.png" alt="Lost and Found Illustration" class="hero-image">
                
                <div class="floating-stats glass" id="hero-stats">
                    <div class="stat-item">
                        <span class="stat-value">50+</span>
                        <span class="stat-label">Items Returned</span>
                    </div>
                    <div class="stat-item" style="border-left: 1px solid rgba(0,0,0,0.1); padding-left: 30px;">
                        <span class="stat-value">99%</span>
                        <span class="stat-label">Safety Rating</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Workflow Section ────────────────────────────────────────── -->
        <section class="workflow-section" id="workflow">
            <div class="sec-hdr">
                <h2>Our Elite <span style="color: #3b82f6;">Recovery</span> Pipeline</h2>
                <p>Designed for efficiency, built for trust. Recovering your items is now a three-step journey.</p>
            </div>
            
            <div class="workflow-grid">
                <div class="workflow-step glass">
                    <div class="step-num">1</div>
                    <i class="fa-solid fa-file-pen"></i>
                    <h3>Quick Report</h3>
                    <p>Submit details and photos of lost or found items in seconds.</p>
                </div>
                <div class="workflow-step glass">
                    <div class="step-num">2</div>
                    <i class="fa-solid fa-shield-check"></i>
                    <h3>Verification</h3>
                    <p>Our intelligent system matches records and alerts stakeholders.</p>
                </div>
                <div class="workflow-step glass">
                    <div class="step-num">3</div>
                    <i class="fa-solid fa-handshake-angle"></i>
                    <h3>Safe Return</h3>
                    <p>Coordinated handovers at secure University checkpoints.</p>
                </div>
            </div>
        </section>

        <!-- ── Features Section ────────────────────────────────────────── -->
        <section class="features-section" id="features">
            <div class="sec-hdr">
                <h2>Advanced <span style="color: #8b5cf6;">Capabilities</span></h2>
                <p>Leveraging modern technology to ensure no item stays lost at Busitema for long.</p>
            </div>
            
            <div class="features-grid">
                <article class="feature-card glass">
                    <div class="feature-icon"><i class="fa-solid fa-bolt"></i></div>
                    <h3>Instant Notifications</h3>
                    <p>Receive real-time alerts the moment a potential match is reported in our system.</p>
                </article>
                <article class="feature-card glass">
                    <div class="feature-icon"><i class="fa-solid fa-fingerprint"></i></div>
                    <h3>Secure Proof</h3>
                    <p>Robust verification system requires claimants to provide specific details or photos.</p>
                </article>
                <article class="feature-card glass">
                    <div class="feature-icon"><i class="fa-solid fa-users-gear"></i></div>
                    <h3>Staff Oversight</h3>
                    <p>Administrators and student leaders ensure the integrity of every recovery process.</p>
                </article>
            </div>
        </section>
    </main>

    <footer style="padding: 60px 8%; border-top: 1px solid rgba(0,0,0,0.08); text-align: center; color: var(--text-secondary);">
        <p>&copy; <?php echo date('Y'); ?> Busitema University. All Rights Reserved. | <a href="privacy_policy.php" style="color: var(--text-primary); text-decoration: none; font-weight: 600;">Privacy Policy</a> | <a href="terms.php" style="color: var(--text-primary); text-decoration: none; font-weight: 600;">Terms of Service</a></p>
    </footer>
</body>
</html>