<?php
// db_connect.php - Configured for local XAMPP / MySQL
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * XAMPP LOCAL CONFIGURATION
 * Update these if you changed your MySQL settings in XAMPP
 */
$servername = "localhost"; 
$username = "root";
$password = "Cine92004"; 
$dbname = "kfc_delivery";
$port = 3306; // Default XAMPP port is 3306, user can change if needed
$db_active = false;

// Try MySQL Connection
try {
    $conn = @new mysqli($servername, $username, $password, $dbname, $port);
    if ($conn && !$conn->connect_error) {
        $conn->set_charset("utf8mb4");
        $db_active = true;
    } else {
        throw new Exception($conn ? $conn->connect_error : "Connection failed");
    }
} catch (Exception $e) {
    $db_active = false;
    // Error message for user if MySQL fails
    $mysql_error = $e->getMessage();
}

function safeEscape($str) {
    global $conn, $db_active;
    if (!$db_active) return addslashes($str);
    return mysqli_real_escape_string($conn, $str);
}

function executeQuery($sql) {
    global $conn, $db_active;
    
    if (!$db_active) {
        return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
    }

    try {
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception("MySQL Query Failed: " . $conn->error . " | SQL: " . $sql);
        }
        return $result;
    } catch (Exception $e) {
        if (stripos(trim($sql), 'SELECT') === 0) {
            return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
        }
        throw $e;
    }
}

function getLastInsertId() {
    global $conn;
    return $conn->insert_id;
}

?>
