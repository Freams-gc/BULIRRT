<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$error = '';
$success = '';
$page_title = 'Edit Item';

$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);

if (!$type || !$id || !in_array($type, ['lost', 'found'])) {
    header('Location: ' . BASE_URL . 'items/my_items.php');
    exit();
}

$conn = getDB();

if ($type == 'lost') {
    $item = getRecord("SELECT * FROM lost_items WHERE lost_id = ? AND user_id = ?", "ii", [$id, $_SESSION['user_id']]);
} else {
    $item = getRecord("SELECT * FROM found_items WHERE found_id = ? AND user_id = ?", "ii", [$id, $_SESSION['user_id']]);
}

if (!$item) {
    header('Location: ' . BASE_URL . 'items/my_items.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    
    if ($type == 'lost') {
        $date = sanitize($_POST['date_lost']);
        $location = sanitize($_POST['location_lost']);
        $sql = "UPDATE lost_items SET title=?, description=?, category=?, date_lost=?, location_lost=? WHERE lost_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $title, $description, $category, $date, $location, $id);
    } else {
        $date = sanitize($_POST['date_found']);
        $location = sanitize($_POST['location_found']);
        $sql = "UPDATE found_items SET title=?, description=?, category=?, date_found=?, location_found=? WHERE found_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $title, $description, $category, $date, $location, $id);
    }
    
    if ($stmt->execute()) {
        $success = 'Item updated successfully!';
        logAudit('Updated item', $type . '_items', $id);
        
        // Refresh item data
        if ($type == 'lost') {
            $item = getRecord("SELECT * FROM lost_items WHERE lost_id = ?", "i", [$id]);
        } else {
            $item = getRecord("SELECT * FROM found_items WHERE found_id = ?", "i", [$id]);
        }
    } else {
        $error = 'Failed to update item. Please try again.';
    }
}

$categories = ['Book', 'Phone', 'Laptop', 'Wallet', 'ID', 'Keys', 'Clothing', 'Other'];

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
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h4 class="mb-0">Edit <?php echo ucfirst($type); ?> Item</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Item Title *</label>
                                <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($item['title']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Category *</label>
                                <select class="form-select" name="category" required>
                                    <option value="">Select category</option>
                                    <?php foreach($categories as $cat): ?>
                                        <option value="<?php echo $cat; ?>" <?php echo $item['category'] == $cat ? 'selected' : ''; ?>>
                                            <?php echo $cat; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description *</label>
                                <textarea class="form-control" name="description" rows="4" required><?php echo htmlspecialchars($item['description']); ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><?php echo $type == 'lost' ? 'Date Lost' : 'Date Found'; ?> *</label>
                                    <input type="date" class="form-control" name="<?php echo $type == 'lost' ? 'date_lost' : 'date_found'; ?>" 
                                           value="<?php echo $type == 'lost' ? $item['date_lost'] : $item['date_found']; ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><?php echo $type == 'lost' ? 'Location Lost' : 'Location Found'; ?> *</label>
                                    <input type="text" class="form-control" name="<?php echo $type == 'lost' ? 'location_lost' : 'location_found'; ?>" 
                                           value="<?php echo htmlspecialchars($type == 'lost' ? $item['location_lost'] : $item['location_found']); ?>" required>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Item
                            </button>
                            <a href="my_items.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>