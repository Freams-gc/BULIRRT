<?php
require_once 'config.php';
$page_title = 'Terms of Service';
include 'includes/guest_header.php';
?>

<div class="container py-5" style="max-width: 800px; margin: 0 auto; background: white; border-radius: 12px; padding: 40px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-top: 40px; margin-bottom: 40px;">
    <h1 class="mb-4 fw-bold" style="color: #0f172a;">Terms of Service</h1>
    <p class="text-muted mb-4">Last updated: <?php echo date('F j, Y'); ?></p>

    <div style="color: #334155; line-height: 1.7;">
        <h4 class="mt-4 mb-3 fw-bold" style="color: #0f172a;">1. Acceptance of Terms</h4>
        <p>By accessing and using the Busitema University Lost Item Reporting and Recovery Tool (BULIRRT), you agree to comply with and be bound by these Terms of Service. This platform is provided strictly for current students, staff, and faculty of Busitema University.</p>

        <h4 class="mt-4 mb-3 fw-bold" style="color: #0f172a;">2. Acceptable Use</h4>
        <p>You agree to use the platform only for its intended purpose: reporting and claiming lost or found items. Submitting false reports, attempting to claim items that do not belong to you, or using the platform to harass other users is strictly prohibited and may result in disciplinary action by the University.</p>

        <h4 class="mt-4 mb-3 fw-bold" style="color: #0f172a;">3. Item Claims and Disputes</h4>
        <p>The University acts solely as a facilitator in the recovery process. Final determination of ownership in disputed cases will be handled by the Dean of Students or relevant Chairpersons. You must provide accurate proof of ownership when claiming high-value items.</p>

        <h4 class="mt-4 mb-3 fw-bold" style="color: #0f172a;">4. Liability</h4>
        <p>Busitema University is not liable for items that are not recovered, or for items that are damaged prior to or during the recovery process. The use of this platform does not guarantee the return of lost property.</p>
    </div>
</div>

<?php include 'includes/guest_footer.php'; ?>
