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
        header("Location: index.php?error=Session+expired.+Please+login.");
        exit();
    }
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        $role = $_SESSION['role'] ?? 'None';
        echo "<div style='font-family:sans-serif; padding:50px; text-align:center;'>
                <h1 style='color:#E4002B;'>Unauthorized Access</h1>
                <p>Your current role is <b>$role</b>, but this page requires <b>" . implode(' or ', $allowed_roles) . "</b>.</p>
                <a href='dashboard_router.php' style='color:blue;'>Return to Dashboard</a>
              </div>";
        exit();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
?>
