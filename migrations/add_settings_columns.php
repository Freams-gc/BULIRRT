<?php
require_once dirname(__DIR__) . '/config.php';

$conn = getDB();

$queries = [
    "ALTER TABLE users ADD COLUMN email_notifications BOOLEAN DEFAULT 1",
    "ALTER TABLE users ADD COLUMN sms_notifications BOOLEAN DEFAULT 0",
    "ALTER TABLE users ADD COLUMN profile_visibility ENUM('public', 'private') DEFAULT 'public'",
    "ALTER TABLE users ADD COLUMN language VARCHAR(10) DEFAULT 'en'"
];

foreach ($queries as $query) {
    try {
        if ($conn->query($query)) {
            echo "Successfully executed: $query\n";
        } else {
            echo "Error executing: $query - " . $conn->error . "\n";
        }
    } catch (Exception $e) {
        echo "Exception: " . $e->getMessage() . "\n";
    }
}

echo "Migration complete.\n";
?>
