<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$page_title = 'Edit Item';
$success = '';
$error = '';

if (!isset($_GET['type']) || !isset($_GET['id'])) {
    header('Location: search.php');
    exit();
}

$type = sanitize($_GET['type']);
$id = (int)$_GET['id'];
$conn = getDB();
$item = null;

if ($type == 'lost') {
    $item = getRecord("SELECT * FROM lost_items WHERE lost_id = ?", "i", [$id]);
} elseif ($type == 'found') {
    $item = getRecord("SELECT * FROM found_items WHERE found_id = ?", "i", [$id]);
}

if (!$item) {
    header('Location: search.php');
    exit();
}

// Check authorization (only item owner or admin/chairperson can edit)
if ($item['user_id'] != $_SESSION['user_id'] && !hasRole(['chairperson_res', 'chairperson_nonres', 'dean', 'admin'])) {
    header('Location: view_item.php?type=' . $type . '&id=' . $id);
    exit();
}

$categories = ['Book', 'Phone', 'Laptop', 'Wallet', 'ID', 'Keys', 'Clothing', 'Other'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $form_date = sanitize($_POST['date']);
    $location = sanitize($_POST['location']);
    
    if (empty($title) || empty($category) || empty($form_date) || empty($location)) {
        $error = "All fields with an asterisk (*) are required.";
    } else {
        $photo_url = $item['photo_url']; // keep existing by default
        
        // Handle photo upload if a new file is provided
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $folder = $type == 'lost' ? 'lost_items/' : 'found_items/';
            $upload_result = uploadFile($_FILES['photo'], UPLOAD_PATH . $folder);
            if ($upload_result['success']) {
                $photo_url = 'uploads/' . $folder . $upload_result['filename'];
            } else {
                $error = "Failed to upload new photo.";
            }
        }
        
        if (!$error) {
            if ($type == 'lost') {
                $stmt = $conn->prepare("UPDATE lost_items SET title=?, description=?, category=?, date_lost=?, location_lost=?, photo_url=? WHERE lost_id=?");
            } else {
                $stmt = $conn->prepare("UPDATE found_items SET title=?, description=?, category=?, date_found=?, location_found=?, photo_url=? WHERE found_id=?");
            }
            
            $stmt->bind_param("ssssssi", $title, $description, $category, $form_date, $location, $photo_url, $id);
            
            if ($stmt->execute()) {
                logAudit('Edited item details', "{$type}_items", $id);
                header("Location: view_item.php?type={$type}&id={$id}");
                exit();
            } else {
                $error = "Failed to update item.";
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>
        
        <div class="col-md-9 col-lg-10">
            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-edit"></i> Edit <?php echo ucfirst($type); ?> Item</h2>
                    <a href="view_item.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Item
                    </a>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="card shadow-sm form-card" style="max-width: 800px;">
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Item Title/Name *</label>
                                <input type="text" class="form-control" name="title" required value="<?php echo htmlspecialchars($item['title']); ?>">
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Category *</label>
                                    <select class="form-select" name="category" required>
                                        <?php foreach($categories as $cat): ?>
                                            <option value="<?php echo $cat; ?>" <?php echo $item['category'] == $cat ? 'selected' : ''; ?>>
                                                <?php echo $cat; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Date *</label>
                                    <?php $item_date = $type == 'lost' ? $item['date_lost'] : $item['date_found']; ?>
                                    <input type="date" class="form-control" name="date" required value="<?php echo $item_date; ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Location *</label>
                                <?php $item_loc = $type == 'lost' ? $item['location_lost'] : $item['location_found']; ?>
                                <input type="text" class="form-control" name="location" required value="<?php echo htmlspecialchars($item_loc); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description / Details</label>
                                <textarea class="form-control" name="description" rows="4"><?php echo htmlspecialchars($item['description']); ?></textarea>
                            </div>

                            <div class="mb-3 border p-3 rounded bg-light">
                                <label class="form-label fw-bold">Current Photo</label>
                                <div class="mb-3 text-center">
                                    <?php if ($item['photo_url'] && file_exists(__DIR__ . '/../' . $item['photo_url'])): ?>
                                        <img src="<?php echo SITE_URL . $item['photo_url']; ?>" style="max-height: 150px; border-radius: 8px; border: 2px solid #e2e8f0; object-fit: contain;">
                                    <?php else: ?>
                                        <p class="text-muted small mb-0">No photo currently attached.</p>
                                    <?php endif; ?>
                                </div>
                                <label class="form-label fw-bold">Update Photo (Optional)</label>
                                <input type="file" class="form-control" name="photo" accept="image/*" id="photo-input">
                                <div class="mt-2 text-center">
                                    <img id="preview-img" style="max-height: 150px; border-radius: 8px; display: none; border: 2px solid #e2e8f0; object-fit: contain; margin: 0 auto;">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-warning w-100 py-2 fw-bold" style="font-size: 1.1rem; border-radius: 12px;">
                                <i class="fas fa-save me-2"></i> Save Changes
                            </button>
                        </form>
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
    } else {
        preview.style.display = 'none';
        preview.src = '';
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
