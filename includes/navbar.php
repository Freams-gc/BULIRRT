<?php
require_once 'functions.php';
$user = getUser();
$unread_count = getUnreadNotifications($_SESSION['user_id']);
?>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        
        <!-- Left: Logo & Brand -->
        <div class="d-flex align-items-center">
            <button class="btn btn-link text-white me-2" id="sidebarToggle" type="button">
                <i class="fas fa-bars fa-lg"></i>
            </button>
            <a class="navbar-brand d-flex align-items-center mb-0" href="<?php echo SITE_URL; ?>dashboard/dashboard.php">
                <img src="<?php echo SITE_URL; ?>assets/img/Busitema Uni319781743.original.png?v=1.1" alt="" width="30" height="30" class="me-2 bg-white rounded-circle p-1">
                <span class="d-none d-sm-inline fw-bold fs-5">BULIRRT</span>
            </a>
        </div>

        <!-- Center: Search Bar (LastPass style) -->
        <div class="d-none d-md-flex mx-auto" style="flex: 0 1 500px;">
            <form action="<?php echo SITE_URL; ?>search/search.php" method="GET" class="w-100 position-relative">
                <i class="fas fa-search position-absolute text-white-50" style="left: 15px; top: 50%; transform: translateY(-50%);"></i>
                <input type="text" name="q" class="form-control text-white" placeholder="search my vault..." 
                       style="background: rgba(255,255,255,0.15); border: none; padding-left: 45px; border-radius: 4px; box-shadow: none;">
            </form>
        </div>

        <!-- Right: Actions & User -->
        <div class="d-flex align-items-center">
            <ul class="navbar-nav ms-auto align-items-center flex-row gap-3">
                
                <?php if (hasRole('admin')): ?>
                    <li class="nav-item d-none d-lg-block">
                        <span class="badge bg-danger rounded px-2 py-1"><i class="fas fa-shield-alt me-1"></i> Admin</span>
                    </li>
                <?php elseif (hasRole('dean')): ?>
                    <li class="nav-item d-none d-lg-block">
                        <span class="badge bg-warning text-dark rounded px-2 py-1"><i class="fas fa-user-tie me-1"></i> Dean</span>
                    </li>
                <?php elseif (hasRole(['chairperson_res', 'chairperson_nonres'])): ?>
                    <li class="nav-item d-none d-lg-block">
                        <span class="badge bg-info text-dark rounded px-2 py-1"><i class="fas fa-user-shield me-1"></i> Chairperson</span>
                    </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a class="nav-link text-white position-relative p-0" href="<?php echo SITE_URL; ?>notifications/notifications.php" title="Notifications">
                        <i class="fas fa-bell fs-5"></i>
                        <?php if ($unread_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.55rem; padding: 0.2rem 0.3rem;">
                                <?php echo $unread_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-item dropdown ms-2">
                    <a class="nav-link dropdown-toggle text-white d-flex align-items-center p-0" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="avatar-sm me-2">
                            <?php if ($user['profile_pic_url'] && file_exists(__DIR__ . '/../' . $user['profile_pic_url'])): ?>
                                <img src="<?php echo SITE_URL . $user['profile_pic_url']; ?>" class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-weight: bold;">
                                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="d-none d-md-flex flex-column" style="line-height: 1.1;">
                            <span class="fw-bold" style="font-size: 0.9rem;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                            <span style="font-size: 0.7rem; opacity: 0.8;"><?php echo getRoleName($_SESSION['user_role']); ?></span>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="border-radius: 4px;">
                        <li><a class="dropdown-item py-2" href="<?php echo SITE_URL; ?>user/profile.php"><i class="fas fa-user-circle me-2 text-muted"></i> My Profile</a></li>
                        <li><a class="dropdown-item py-2" href="<?php echo SITE_URL; ?>user/settings.php"><i class="fas fa-cog me-2 text-muted"></i> Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="<?php echo SITE_URL; ?>auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>