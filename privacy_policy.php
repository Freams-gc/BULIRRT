<?php
require_once 'config.php';
$page_title = 'Privacy Policy';
include 'includes/guest_header.php';
?>

<div class="container py-5" style="max-width: 800px; margin: 0 auto; background: white; border-radius: 12px; padding: 40px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-top: 40px; margin-bottom: 40px;">
    <h1 class="mb-4 fw-bold" style="color: #0f172a;">Privacy Policy</h1>
    <p class="text-muted mb-4">Last updated: <?php echo date('F j, Y'); ?></p>

    <div style="color: #334155; line-height: 1.7;">
        <h4 class="mt-4 mb-3 fw-bold" style="color: #0f172a;">1. Information We Collect</h4>
        <p>The Busitema University Lost Item Reporting and Recovery Tool (BULIRRT) collects personal information when you register, including your name, university email address, phone number, and residence type. We also collect data regarding the items you report as lost or found, including descriptions, locations, and uploaded images.</p>

        <h4 class="mt-4 mb-3 fw-bold" style="color: #0f172a;">2. How We Use Your Information</h4>
        <p>Your information is used exclusively to facilitate the recovery of lost items within the Busitema University community. We use your contact information to notify you of potential matches and to allow administrators to coordinate the return of items. We do not sell or share your personal data with third parties.</p>

        <h4 class="mt-4 mb-3 fw-bold" style="color: #0f172a;">3. Data Security</h4>
        <p>We implement industry-standard security measures to protect your personal information. Passwords are cryptographically hashed, and sensitive reporter information is hidden from guest users to prevent spam or abuse.</p>

        <h4 class="mt-4 mb-3 fw-bold" style="color: #0f172a;">4. Contact Us</h4>
        <p>If you have questions about this privacy policy or your data, please contact the Dean of Students office or the System Administrator.</p>
    </div>
</div>

<?php include 'includes/guest_footer.php'; ?>
