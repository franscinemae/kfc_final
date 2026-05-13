<?php
// db_connect.php - Configured for local XAMPP / MySQL with SQLite fallback
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "kfc_delivery";

$db_active = false;
$use_sqlite = false;

try {
    $conn = @new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception($conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    $db_active = true;
} catch (Exception $e) {
    // Falls back to SQLite if MySQL is unavailable (Common in Preview)
    try {
        $sqlite_path = __DIR__ . '/kfc_delivery.sqlite';
        $needs_init = !file_exists($sqlite_path);
        $sqlite_conn = new PDO('sqlite:' . $sqlite_path);
        $sqlite_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        if ($needs_init) {
            require_once __DIR__ . '/init_sqlite.php';
        }
        
        $use_sqlite = true;
        $db_active = true;
    } catch (Exception $ex) {
        $db_active = false;
        $db_error = $ex->getMessage();
    }
}

function safeEscape($str) {
    global $conn, $db_active, $use_sqlite;
    if (!$db_active) return addslashes($str);
    if ($use_sqlite) return str_replace("'", "''", $str); 
    return mysqli_real_escape_string($conn, $str);
}

function executeQuery($sql) {
    global $conn, $sqlite_conn, $db_active, $use_sqlite;
    
    if (!$db_active) {
        return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
    }

    if ($use_sqlite) {
        try {
            $sqlite_sql = str_ireplace('MYSQL_TIMESTAMP', 'CURRENT_TIMESTAMP', $sql);
            $sqlite_sql = str_ireplace('CURDATE()', "DATE('now')", $sqlite_sql);
            $sqlite_sql = str_ireplace('NOW()', "DATETIME('now')", $sqlite_sql);
            $stmt = $sqlite_conn->query($sqlite_sql);
            if (!$stmt) return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
            
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return new class($rows) {
                private $rows;
                private $pointer = 0;
                public $num_rows;
                public function __construct($rows) {
                    $this->rows = $rows;
                    $this->num_rows = count($rows);
                }
                public function fetch_assoc() {
                    if ($this->pointer >= $this->num_rows) return null;
                    return $this->rows[$this->pointer++];
                }
            };
        } catch (Exception $e) {
            return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
        }
    }

    try {
        $result = $conn->query($sql);
        if (!$result) {
            return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
        }
        return $result;
    } catch (Exception $e) {
        // If it's a constraint error, we might want to throw it to the caller (who should handle it with try-catch)
        // But for generic queries, we return empty result to avoid fatal crash
        if (stripos($sql, 'SELECT') === 0) {
            return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
        }
        throw $e; // Re-throw for dangerous write operations
    }
}

function getLastInsertId() {
    global $conn, $sqlite_conn, $use_sqlite;
    if ($use_sqlite) {
        return $sqlite_conn->lastInsertId();
    }
    return $conn->insert_id;
}

?>
