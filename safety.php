<?php
require_once __DIR__ . '/config.php';
requireLogin();

$page_title = 'Safety Tips';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>
<style>
    .tip-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        border-left: 4px solid #3498db;
    }
    .tip-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    .tip-icon {
        font-size: 2rem;
        margin-bottom: 15px;
    }
</style>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>
        
        <div class="col-md-9 col-lg-10">
            <div class="p-4">
                <h2 class="mb-4"><i class="fas fa-shield-alt"></i> Safety Tips</h2>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="tip-card">
                            <div class="tip-icon">
                                <i class="fas fa-eye text-primary"></i>
                            </div>
                            <h5>Always Be Aware</h5>
                            <p>Keep an eye on your belongings at all times, especially in crowded areas like the library, cafeteria, and lecture halls.</p>
                        </div>
                        
                        <div class="tip-card">
                            <div class="tip-icon">
                                <i class="fas fa-tag text-success"></i>
                            </div>
                            <h5>Label Your Items</h5>
                            <p>Put your name and contact information on valuable items. Use stickers or permanent markers.</p>
                        </div>
                        
                        <div class="tip-card">
                            <div class="tip-icon">
                                <i class="fas fa-mobile-alt text-info"></i>
                            </div>
                            <h5>Use Tracking Apps</h5>
                            <p>Install tracking apps on your phone and laptop to help locate them if lost or stolen.</p>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="tip-card">
                            <div class="tip-icon">
                                <i class="fas fa-camera text-warning"></i>
                            </div>
                            <h5>Take Photos</h5>
                            <p>Keep photos of your valuable items, including serial numbers and unique features.</p>
                        </div>
                        
                        <div class="tip-card">
                            <div class="tip-icon">
                                <i class="fas fa-clock text-danger"></i>
                            </div>
                            <h5>Report Immediately</h5>
                            <p>Report lost items as soon as you notice they're missing. The sooner you report, the better chance of recovery.</p>
                        </div>
                        
                        <div class="tip-card">
                            <div class="tip-icon">
                                <i class="fas fa-handshake text-secondary"></i>
                            </div>
                            <h5>Meet in Safe Places</h5>
                            <p>When returning found items, meet in well-lit, public areas on campus like the security office.</p>
                        </div>
                    </div>
                </div>
                
                <div class="alert alert-info mt-4">
                    <i class="fas fa-info-circle"></i> <strong>Emergency Contacts:</strong>
                    <ul class="mt-2 mb-0">
                        <li>Campus Security: 0772-123-456</li>
                        <li>Dean of Students Office: 0753-123-456</li>
                        <li>Police Emergency: 999</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>