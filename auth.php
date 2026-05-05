<?php
session_start();
require_once __DIR__ . '/db_connect.php';

// Ensure executeQuery is defined if db_connect somehow missed it
if (!function_exists('executeQuery')) {
    function executeQuery($sql) {
        global $conn;
        $result = $conn->query($sql);
        if (!$result) {
            die("Query failed: " . $conn->error . " | SQL: " . $sql);
        }
        return $result;
    }
}

function checkRole($allowed_roles) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit();
    }
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        echo "Unauthorized access.";
        exit();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
?>
