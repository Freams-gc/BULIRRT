<?php
require_once '../config.php';
requireRole(['admin', 'dean']);

$type = $_GET['type'] ?? '';
$conn = getDB();

if (!in_array($type, ['users', 'lost', 'found', 'claims'])) {
    die("Invalid export type.");
}

$filename = "export_{$type}_" . date('Ymd') . ".csv";

// Set headers for CSV download
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

$output = fopen("php://output", "w");

if ($type == 'users') {
    fputcsv($output, ['User ID', 'Name', 'Email', 'Phone', 'Role', 'Residence Type', 'Status', 'Registration Date']);
    $result = $conn->query("SELECT user_id, name, email, phone, role, residence_type, status, registration_date FROM users ORDER BY registration_date DESC");
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
    logAudit('Exported Users Data to CSV', 'users', $_SESSION['user_id']);
} 
elseif ($type == 'lost') {
    fputcsv($output, ['Item ID', 'Reporter ID', 'Title', 'Category', 'Description', 'Date Lost', 'Location Lost', 'Status', 'High Value', 'Reported Date']);
    $result = $conn->query("SELECT lost_id, user_id, title, category, description, date_lost, location_lost, status, is_high_value, reported_date FROM lost_items ORDER BY reported_date DESC");
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
    logAudit('Exported Lost Items Data to CSV', 'lost_items', $_SESSION['user_id']);
}
elseif ($type == 'found') {
    fputcsv($output, ['Item ID', 'Reporter ID', 'Title', 'Category', 'Description', 'Date Found', 'Location Found', 'Status', 'High Value', 'Reported Date']);
    $result = $conn->query("SELECT found_id, user_id, title, category, description, date_found, location_found, status, is_high_value, reported_date FROM found_items ORDER BY reported_date DESC");
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
    logAudit('Exported Found Items Data to CSV', 'found_items', $_SESSION['user_id']);
}
elseif ($type == 'claims') {
    fputcsv($output, ['Claim ID', 'Item ID', 'Claimant ID', 'Status', 'Claim Date']);
    $result = $conn->query("SELECT claim_id, found_id, user_id, status, claim_date FROM claims ORDER BY claim_date DESC");
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
    logAudit('Exported Claims Data to CSV', 'claims', $_SESSION['user_id']);
}

fclose($output);
exit();
