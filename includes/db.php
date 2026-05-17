<?php
// includes/db.php - Database operations

function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
    }
    return $conn;
}

// Execute query with prepared statement
function executeQuery($sql, $types = "", $params = []) {
    $conn = getDB();
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

// Get single record
function getRecord($sql, $types = "", $params = []) {
    $rows = getRecords($sql, $types, $params);
    return count($rows) > 0 ? $rows[0] : null;
}

// Get multiple records
function getRecords($sql, $types = "", $params = []) {
    $stmt = executeQuery($sql, $types, $params);
    
    // Use native mysqlnd result fetching instead of archaic bind_result dynamics
    $result = $stmt->get_result();
    
    if ($result) {
        $rows = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $rows = [];
    }
    
    $stmt->close();
    return $rows;
}

// Insert record and return ID
function insertRecord($sql, $types = "", $params = []) {
    $conn = getDB();
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $conn->insert_id;
}

// Update record
function updateRecord($sql, $types = "", $params = []) {
    $stmt = executeQuery($sql, $types, $params);
    return $stmt->affected_rows;
}

// Delete record
function deleteRecord($sql, $types = "", $params = []) {
    $stmt = executeQuery($sql, $types, $params);
    return $stmt->affected_rows;
}
?>