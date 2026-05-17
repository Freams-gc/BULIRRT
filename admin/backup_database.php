<?php
require_once __DIR__ . '/../config.php';
requireRole(['admin']);

// Get all tables
$conn = getDB();
$tables = [];
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_array()) {
    $tables[] = $row[0];
}

$backup_sql = "-- Lost Items System Database Backup\n";
$backup_sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";

foreach ($tables as $table) {
    $result = $conn->query("SELECT * FROM $table");
    $num_fields = $result->field_count;
    
    $backup_sql .= "DROP TABLE IF EXISTS $table;\n";
    
    $create_result = $conn->query("SHOW CREATE TABLE $table");
    $create_row = $create_result->fetch_row();
    $backup_sql .= $create_row[1] . ";\n\n";
    
    while ($row = $result->fetch_row()) {
        $backup_sql .= "INSERT INTO $table VALUES(";
        for ($j = 0; $j < $num_fields; $j++) {
            $row[$j] = addslashes($row[$j]);
            $backup_sql .= '"' . $row[$j] . '"';
            if ($j < ($num_fields - 1)) {
                $backup_sql .= ',';
            }
        }
        $backup_sql .= ");\n";
    }
    $backup_sql .= "\n";
}

// Save backup file
$filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
$backup_dir = __DIR__ . '/../backups/';

if (!file_exists($backup_dir)) {
    mkdir($backup_dir, 0777, true);
}

file_put_contents($backup_dir . $filename, $backup_sql);

logAudit('Created database backup', 'backup', null);

// Download the file
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($backup_dir . $filename));
readfile($backup_dir . $filename);

// Clean up
unlink($backup_dir . $filename);
exit();
?>