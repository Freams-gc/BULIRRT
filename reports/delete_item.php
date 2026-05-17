<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);

if (!$type || !$id || !in_array($type, ['lost', 'found'])) {
    header('Location: ' . BASE_URL . 'items/my_items.php');
    exit();
}

$conn = getDB();

// Verify ownership
if ($type == 'lost') {
    $item = getRecord("SELECT * FROM lost_items WHERE lost_id = ? AND user_id = ?", "ii", [$id, $_SESSION['user_id']]);
    if ($item) {
        $conn->query("DELETE FROM lost_items WHERE lost_id = $id");
        logAudit('Deleted lost item', 'lost_items', $id);
    }
} else {
    $item = getRecord("SELECT * FROM found_items WHERE found_id = ? AND user_id = ?", "ii", [$id, $_SESSION['user_id']]);
    if ($item) {
        $conn->query("DELETE FROM found_items WHERE found_id = $id");
        logAudit('Deleted found item', 'found_items', $id);
    }
}

header('Location: ' . BASE_URL . 'items/my_items.php');
exit();
?>