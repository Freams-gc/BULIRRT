<?php
require_once '../config.php';
requireLogin();

$error = '';
$success = '';
$page_title = 'Report Lost Item';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $date_lost = sanitize($_POST['date_lost']);
    $location_lost = sanitize($_POST['location_lost']);
    
    // Handle photo upload
    $photo_url = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $upload_result = uploadFile($_FILES['photo'], UPLOAD_PATH . 'lost_items/');
        if ($upload_result['success']) {
            $photo_url = 'uploads/lost_items/' . $upload_result['filename'];
        }
    }
    
    $conn = getDB();
    $stmt = $conn->prepare("INSERT INTO lost_items (user_id, title, description, category, date_lost, location_lost, photo_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $_SESSION['user_id'], $title, $description, $category, $date_lost, $location_lost, $photo_url);
    
    if ($stmt->execute()) {
        $success = 'Your lost item has been reported. We will notify you if a matching found item is reported.';
        logAudit('Reported lost item', 'lost_items', $conn->insert_id);
    } else {
        $error = 'Failed to report item. Please try again.';
    }
}

$categories = ['Book', 'Phone', 'Laptop', 'Wallet', 'ID', 'Keys', 'Clothing', 'Other'];
include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* ── Report Form Premium ────────────────────────────────────────────────── */
.rf-wrapper { max-width: 800px; margin: 0 auto; }
.rf-card {
    background: white; border-radius: 24px; border: 1px solid rgba(0,0,0,0.06);
    box-shadow: 0 10px 40px rgba(0,0,0,0.05); overflow: hidden;
}
.rf-hdr {
    background: #dc2626; color: white; padding: 35px 40px; border-bottom: 1px solid rgba(0,0,0,0.1);
}
.rf-hdr h3 { font-weight: 800; margin-bottom: 8px; }
.rf-hdr p { opacity: 0.85; margin: 0; font-size: 0.95rem; }

.rf-body { padding: 40px; }
.rf-section-title {
    font-size: 0.75rem; font-weight: 800; color: #95a5a6;
    text-transform: uppercase; letter-spacing: 1px; margin-bottom: 20px;
    display: flex; align-items: center; gap: 10px;
}
.rf-section-title::after { content: ""; flex: 1; height: 1px; background: #f0f0f0; }

.rf-label { font-weight: 700; font-size: 0.88rem; color: #2c3e50; margin-bottom: 10px; display: block; }
.rf-input-group { position: relative; margin-bottom: 25px; }
.rf-input-group i { position: absolute; left: 16px; top: 15px; color: #bdc3c7; font-size: 1rem; }
.rf-control {
    padding-left: 45px; border-radius: 12px; border: 2px solid #ebedef;
    height: 52px; font-weight: 600; transition: all 0.2s;
}
.rf-control:focus { border-color: #dc2626; box-shadow: 0 0 0 4px rgba(220,38,38,0.1); }
textarea.rf-control { height: auto; padding-top: 12px; }

.rf-file-box {
    border: 2px dashed #ebedef; border-radius: 16px; padding: 25px;
    text-align: center; background: #fafafa; transition: all 0.2s;
    cursor: pointer; position: relative; margin-bottom: 25px;
}
.rf-file-box:hover { border-color: #3498db; background: #f0f4ff; }
.rf-file-box i { font-size: 2rem; color: #bdc3c7; margin-bottom: 10px; }
.rf-file-input { position: absolute; width: 100%; height: 100%; top: 0; left: 0; opacity: 0; cursor: pointer; }

.rf-preview {
    margin-top: 15px; width: 150px; height: 150px; border-radius: 12px;
    object-fit: cover; display: none; border: 4px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.rf-btn {
    height: 56px; border-radius: 14px; font-weight: 800; font-size: 1rem;
    transition: all 0.3s; background: #dc2626; border: none; color: white;
}
.rf-btn:hover { background: #b91c1c; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(220,38,38,0.3); }

/* Custom date input styling */
input[type="date"]::-webkit-calendar-picker-indicator {
    filter: invert(0.6); margin-right: 12px;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <div class="col-md-9 col-lg-10">
            <div class="p-4">
                
                <div class="rf-wrapper">
                    
                    <!-- Alert Notifications -->
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-check-circle fa-2x me-3"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Report Successful!</h6>
                                    <p class="mb-0 small"><?php echo $success; ?></p>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="rf-card">
                        <div class="rf-hdr">
                            <h3><i class="fas fa-search-plus me-2"></i>Report Lost Item</h3>
                            <p>Provide detailed information to help our team and other students identify your item.</p>
                        </div>
                        
                        <div class="rf-body">
                            <form method="POST" action="" enctype="multipart/form-data">
                                
                                <div class="rf-section-title">Common Details</div>

                                <div class="row">
                                    <div class="col-md-8">
                                        <label class="rf-label">Item Title <span class="text-danger">*</span></label>
                                        <div class="rf-input-group">
                                            <i class="fas fa-heading"></i>
                                            <input type="text" class="form-control rf-control" name="title" required placeholder="e.g., Blue Samsung Galaxy S21">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="rf-label">Category <span class="text-danger">*</span></label>
                                        <div class="rf-input-group">
                                            <i class="fas fa-tag"></i>
                                            <select class="form-select rf-control" name="category" required style="padding-left:45px">
                                                <option value="">Select Category</option>
                                                <?php foreach($categories as $cat): ?>
                                                    <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <label class="rf-label">Item Description <span class="text-danger">*</span></label>
                                <div class="rf-input-group">
                                    <i class="fas fa-align-left"></i>
                                    <textarea class="form-control rf-control" name="description" rows="4" required placeholder="Describe distinctive features, marks, or stickers..."></textarea>
                                </div>

                                <div class="rf-section-title">Timeline & Location</div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="rf-label">Approximate Date Lost <span class="text-danger">*</span></label>
                                        <div class="rf-input-group">
                                            <i class="fas fa-calendar-alt"></i>
                                            <input type="date" class="form-control rf-control" name="date_lost" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="rf-label">Estimated Location <span class="text-danger">*</span></label>
                                        <div class="rf-input-group">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <input type="text" class="form-control rf-control" name="location_lost" required placeholder="e.g., Library 2nd Floor, Hall of Residence">
                                        </div>
                                    </div>
                                </div>

                                <div class="rf-section-title">Media Identification</div>
                                
                                <label class="rf-label">Item Photo (Optional)</label>
                                <div class="rf-file-box" id="drop-area">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <div class="fw-bold text-dark">Click to upload photo</div>
                                    <div class="small text-muted">PNG, JPG or JPEG (Max 5MB)</div>
                                    <input type="file" class="rf-file-input" name="photo" accept="image/*" id="photo-input">
                                    <center><img id="preview-img" class="rf-preview" alt="Preview"></center>
                                </div>

                                <div class="alert alert-light border-0 rounded-4 p-3 mb-4 d-flex align-items-center gap-3">
                                    <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary">
                                        <i class="fas fa-info-circle fa-lg"></i>
                                    </div>
                                    <div class="small text-muted">
                                        Our system will cross-reference your report with newly submitted items. You'll receive a push notification if a potential match is found.
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary rf-btn w-100">
                                    <i class="fas fa-paper-plane me-2"></i>Submit Lost Report
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('photo-input').addEventListener('change', function(e) {
    const preview = document.getElementById('preview-img');
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

<?php include '../includes/footer.php'; ?>