<?php
require_once 'config.php';
require_once 'database_config.php';

try {
    // Test connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    echo "Database connection successful!\n";

    // Check basic tables
    $tables = ['users', 'items', 'claims', 'messages', 'notifications', 'archived_items'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows > 0) {
            echo "Table '$table' exists.\n";
        } else {
            echo "Table '$table' DOES NOT EXIST.\n";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
