<?php
// db_connect.php - Configured for local XAMPP / MySQL
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username = "root";
$password = "Cine92004"; 
$dbname = "kfc_delivery";
$port = 3306;

try {
    $conn = new mysqli($servername, $username, $password, $dbname, $port);
    if ($conn->connect_error) {
        throw new Exception($conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    $db_active = true;
} catch (Exception $e) {
    // Show real error so you can fix it
    die("❌ MySQL Connection Failed: " . $e->getMessage() . 
        "<br><br>✅ Make sure:<br>
        1. XAMPP MySQL is running<br>
        2. Database 'kfc_delivery' exists in phpMyAdmin<br>
        3. Password is correct<br>
        4. MySQL port is 3307 (check XAMPP Control Panel)");
}

function safeEscape($str) {
    global $conn;
    return mysqli_real_escape_string($conn, $str);
}

function executeQuery($sql) {
    global $conn;
    $result = $conn->query($sql);
    if (!$result) {
        // Log error but don't crash on SELECT failures
        error_log("Query failed: " . $conn->error . " | SQL: " . $sql);
        if (stripos(trim($sql), 'SELECT') === 0) {
            return new class { 
                public $num_rows = 0; 
                public function fetch_assoc() { return null; } 
            };
        }
    }
    return $result;
}
?>