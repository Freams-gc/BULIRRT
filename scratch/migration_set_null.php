<?php
require 'config.php';
$conn = getDB();

$database = 'lost_items_system';

// List of foreign keys to update to SET NULL
$migrations = [
    ['table' => 'lost_items',   'col' => 'user_id',       'ref' => 'users(user_id)'],
    ['table' => 'found_items',  'col' => 'user_id',       'ref' => 'users(user_id)'],
    ['table' => 'claims',       'col' => 'claimant_id',   'ref' => 'users(user_id)'],
    ['table' => 'escalations',  'col' => 'claim_id',      'ref' => 'claims(claim_id)'], // Claims should also SET NULL if possible
    ['table' => 'escalations',  'col' => 'escalated_by',  'ref' => 'users(user_id)'],
    ['table' => 'audit_logs',   'col' => 'user_id',       'ref' => 'users(user_id)'],
    ['table' => 'notifications','col' => 'user_id',       'ref' => 'users(user_id)'],
    ['table' => 'messages',     'col' => 'sender_id',     'ref' => 'users(user_id)'],
    ['table' => 'messages',     'col' => 'receiver_id',   'ref' => 'users(user_id)']
];

echo "Starting Deletion Resilience Migration...\n";

foreach ($migrations as $m) {
    $table = $m['table'];
    $col = $m['col'];
    $ref = $m['ref'];
    
    echo "Processing $table ($col)...\n";
    
    // 1. Find existing constraint name
    $sql = "SELECT CONSTRAINT_NAME 
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
            WHERE TABLE_NAME = '$table' 
            AND COLUMN_NAME = '$col' 
            AND REFERENCED_TABLE_NAME IS NOT NULL
            AND TABLE_SCHEMA = '$database'";
    
    $res = $conn->query($sql);
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $old_name = $row['CONSTRAINT_NAME'];
            echo " - Dropping old constraint: $old_name\n";
            $conn->query("ALTER TABLE $table DROP FOREIGN KEY $old_name");
        }
    }
    
    // 2. Ensure column allows NULL
    echo " - Enabling NULL for $col\n";
    // We need to know the column type. For simplicity, we'll assume INT(11) which is standard for IDs here.
    // In a more robust script we'd check the type first.
    $conn->query("ALTER TABLE $table MODIFY $col INT(11) NULL");
    
    // 3. Add new SET NULL constraint
    echo " - Adding SET NULL constraint\n";
    $new_name = "fk_{$table}_{$col}_resilient";
    $add_sql = "ALTER TABLE $table ADD CONSTRAINT $new_name FOREIGN KEY ($col) REFERENCES $ref ON DELETE SET NULL ON UPDATE CASCADE";
    
    if ($conn->query($add_sql)) {
        echo " - SUCCESS\n";
    } else {
        echo " - ERROR: " . $conn->error . "\n";
    }
}

echo "\nMigration Complete.\n";
