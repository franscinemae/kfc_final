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
$password = ""; 
$dbname = "kfc_delivery";

$db_active = false;
$use_sqlite = false;

// 1. Try MySQL (Primary for XAMPP User)
try {
    $conn = @new mysqli($servername, $username, $password, $dbname);
    if ($conn && !$conn->connect_error) {
        $conn->set_charset("utf8mb4");
        $db_active = true;
        // Success! Using MySQL
    } else {
        throw new Exception($conn ? $conn->connect_error : "Connection failed");
    }
} catch (Exception $e) {
    // 2. Cloud Fallback (Only for AI Studio Preview)
    // If you are on XAMPP and see this, check if your MySQL is running and database exists
    try {
        $sqlite_path = __DIR__ . '/kfc_delivery.sqlite';
        $sqlite_conn = new PDO('sqlite:' . $sqlite_path);
        $sqlite_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Ensure core tables exist in SQLite
        require_once __DIR__ . '/init_sqlite.php';
        
        $use_sqlite = true;
        $db_active = true;
    } catch (Exception $ex) {
        $db_active = false;
        die("Database Connection Error: Could not connect to MySQL (Local) or SQLite (Cloud). <br>" . $e->getMessage());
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
            
            // Handle TIMESTAMPDIFF(MINUTE, start, end) -> (strftime('%s', end) - strftime('%s', start)) / 60
            if (preg_match('/TIMESTAMPDIFF\(MINUTE,\s*([^,]+),\s*([^)]+)\)/i', $sqlite_sql, $matches)) {
                $start = trim($matches[1]);
                $end = trim($matches[2]);
                $sqlite_sql = str_ireplace($matches[0], "(strftime('%s', $end) - strftime('%s', $start)) / 60", $sqlite_sql);
            }
            
            $stmt = $sqlite_conn->query($sqlite_sql);
            if (!$stmt) {
                // If query() returns false and didn't throw (unlikely with ERRMODE_EXCEPTION)
                throw new Exception("SQLite Query Failed: " . implode(" ", $sqlite_conn->errorInfo()));
            }
            
            // Only try to fetch if it's a SELECT query
            if (stripos(trim($sqlite_sql), 'SELECT') === 0) {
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
            }
            // For INSERT/UPDATE/DELETE, return a dummy object that indicates success
            return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
            
        } catch (Exception $e) {
            // Re-throw if it's a write operation so calling code can catch/display it
            if (stripos(trim($sql), 'SELECT') !== 0) {
                throw $e;
            }
            return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
        }
    }

    try {
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception("MySQL Query Failed: " . $conn->error . " | SQL: " . $sql);
        }
        return $result;
    } catch (Exception $e) {
        // Only return dummy for SELECT queries to avoid fatal crashes on read
        if (stripos(trim($sql), 'SELECT') === 0) {
            return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
        }
        throw $e; // Re-throw for write operations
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
