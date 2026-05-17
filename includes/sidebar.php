<?php
$current_page = basename($_SERVER['PHP_SELF']);
$current_section = getCurrentSection();
?>
<div class="sidebar d-flex flex-column" id="mainSidebar">
    <div class="sidebar-header px-4 py-3 border-bottom border-secondary d-flex align-items-center justify-content-between">
        <!-- Desktop: Collapse button -->
        <a href="#" class="text-white text-decoration-none d-flex align-items-center d-none d-lg-flex" id="sidebarCollapseBtn">
            <i class="fas fa-arrow-left me-2"></i>
            <span class="fw-bold">Collapse</span>
        </a>
        <!-- Mobile: Site brand inside sidebar -->
        <span class="text-white fw-bold d-lg-none">Menu</span>
        <!-- Mobile: Close button -->
        <button class="btn btn-sm btn-link text-white p-0 d-lg-none" id="sidebarClose" aria-label="Close sidebar">
            <i class="fas fa-times fa-lg"></i>
        </button>
    </div>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'dashboard.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>dashboard/dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'report_lost.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>reports/report_lost.php">
                <i class="fas fa-frown"></i> Report Lost Item
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'report_found.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>reports/report_found.php">
                <i class="fas fa-smile"></i> Report Found Item
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'search.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>search/search.php">
                <i class="fas fa-search"></i> Search Items
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'my_items.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>items/my_items.php">
                <i class="fas fa-boxes"></i> My Items
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'my_claims.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>claims/my_claims.php">
                <i class="fas fa-file-alt"></i> My Claims
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'messages.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>messages/messages.php">
                <i class="fas fa-envelope"></i> Messages
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'profile.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>user/profile.php">
                <i class="fas fa-user"></i> Profile
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'settings.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>user/settings.php">
                <i class="fas fa-cog"></i> Settings
            </a>
        </li>

        <?php if (hasRole(['chairperson_res', 'chairperson_nonres', 'dean', 'admin'])): ?>
        <div class="sidebar-section-title">Administration</div>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'pending_reviews.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>admin/pending_reviews.php">
                <i class="fas fa-tasks"></i> Review Queue
            </a>
        </li>
        <?php endif; ?>

        <?php if (hasRole(['dean', 'admin'])): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'manage_users.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>admin/manage_users.php">
                <i class="fas fa-users"></i> Manage Users
            </a>
        </li>
        <?php endif; ?>

        <?php if (hasRole('dean')): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'dean_dashboard.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>dashboard/dean_dashboard.php">
                <i class="fas fa-user-tie"></i> Dean Panel
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'escalated_claims.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>claims/escalated_claims.php">
                <i class="fas fa-exclamation-triangle"></i> Escalated Claims
                <?php
                $esc_count = getDB()->query(
                    "SELECT COUNT(*) AS c FROM claims c
                     JOIN escalations e ON c.claim_id = e.claim_id
                     WHERE c.status = 'escalated' AND e.status = 'pending_dean'"
                )->fetch_assoc()['c'];
                if ($esc_count > 0): ?>
                    <span class="badge bg-danger rounded-pill ms-1"><?php echo $esc_count; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <?php endif; ?>

        <?php if (hasRole(['chairperson_res', 'chairperson_nonres'])): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'chairperson_dashboard.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>dashboard/chairperson_dashboard.php">
                <i class="fas fa-user-shield"></i> Chairperson Panel
            </a>
        </li>
        <?php endif; ?>

        <?php if (hasRole('admin')): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'admin_dashboard.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>dashboard/admin_dashboard.php">
                <i class="fas fa-shield-alt"></i> Admin Panel
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_section == 'assign_roles.php' ? 'active' : ''; ?>"
               href="<?php echo SITE_URL; ?>admin/assign_roles.php">
                <i class="fas fa-user-tag"></i> Assign Roles
            </a>
        </li>
        <?php endif; ?>

    </ul>
</div>