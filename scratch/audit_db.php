<?php
require 'config.php';
$conn = getDB();

echo "--- FOREIGN KEYS REFERENCING 'users' ---\n";
$sql = "SELECT 
            TABLE_NAME, 
            COLUMN_NAME, 
            CONSTRAINT_NAME 
        FROM 
            INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
        WHERE 
            REFERENCED_TABLE_NAME = 'users' 
            AND TABLE_SCHEMA = 'lost_items_system'";

$res = $conn->query($sql);
if ($res) {
    while($row = $res->fetch_assoc()) {
        $table = $row['TABLE_NAME'];
        $constraint = $row['CONSTRAINT_NAME'];
        
        // Now find the delete rule
        $rule_sql = "SELECT DELETE_RULE 
                     FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS 
                     WHERE CONSTRAINT_NAME = '$constraint' 
                     AND CONSTRAINT_SCHEMA = 'lost_items_system'";
        $rule_res = $conn->query($rule_sql);
        $rule = $rule_res ? $rule_res->fetch_assoc()['DELETE_RULE'] : 'UNKNOWN';
        
        echo "Table: $table, Column: {$row['COLUMN_NAME']}, Constraint: $constraint, Delete Rule: $rule\n";
    }
} else {
    echo "Error checking constraints: " . $conn->error . "\n";
}

echo "\n--- ORPHANED RECORDS CHECK ---\n";
$tables = ['lost_items', 'found_items', 'claims', 'escalations', 'audit_logs', 'notifications'];
foreach ($tables as $t) {
    $res = $conn->query("SELECT COUNT(*) as c FROM $t WHERE user_id IS NULL");
    if (!$res) {
        // Some tables might use different column names like 'sender_id', 'claimant_id'
        // Let's try to be smart or just check the common ones
        $col = ($t == 'claims') ? 'claimant_id' : (($t == 'audit_logs') ? 'user_id' : 'user_id');
        $res = $conn->query("SELECT COUNT(*) as c FROM $t WHERE $col IS NULL");
    }
    
    if ($res) {
        echo "Table $t: " . $res->fetch_assoc()['c'] . " rows with NULL user reference\n";
    } else {
        echo "Table $t: Column not found or table doesn't exist\n";
    }
}
