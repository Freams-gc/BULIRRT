<?php
require_once dirname(__DIR__) . '/config.php';

$conn = getDB();

// Check if theme column exists
$res = $conn->query("SHOW COLUMNS FROM users LIKE 'theme'");
if ($res->num_rows == 0) {
    echo "Adding 'theme' column to users table...\n";
    $q = "ALTER TABLE users ADD COLUMN theme VARCHAR(20) DEFAULT 'light'";
    if ($conn->query($q)) {
        echo "Successfully added 'theme' column.\n";
    } else {
        echo "Error adding column: " . $conn->error . "\n";
    }
} else {
    echo "'theme' column already exists.\n";
}

echo "Database verification complete.\n";
?>
