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
        if (!file_exists($sqlite_path)) {
            // Auto-initialize SQLite if it doesn't exist
            require_once __DIR__ . '/init_sqlite.php';
        }
        $sqlite_conn = new PDO('sqlite:' . $sqlite_path);
        $sqlite_conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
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
    if ($use_sqlite) return $str; // PDO handles escaping via prepared statements or we assume simple queries
    return mysqli_real_escape_string($conn, $str);
}

function executeQuery($sql) {
    global $conn, $sqlite_conn, $db_active, $use_sqlite;
    
    if (!$db_active) {
        return getMockResult($sql);
    }

    if ($use_sqlite) {
        // Simple shim to make PDO result look like MySQLi result for existing code
        try {
            // Basic SQL translation (SQLite vs MySQL)
            $sqlite_sql = str_ireplace('MYSQL_TIMESTAMP', 'CURRENT_TIMESTAMP', $sql);
            $stmt = $sqlite_conn->query($sqlite_sql);
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            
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
            return getMockResult($sql);
        }
    }

    $result = $conn->query($sql);
    if (!$result && stripos($sql, 'SELECT') === 0) {
        return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
    }
    return $result;
}

function getMockResult($sql) {
    return new class($sql) {
        public $num_rows = 1;
        private $sql;
        private $pointer = 0;
        public function __construct($sql) { 
            $this->sql = strtoupper($sql); 
            if (strpos($this->sql, 'DISTINCT ITEM_CATEG') !== false) $this->num_rows = 5;
            if (strpos($this->sql, 'SELECT') === false) $this->num_rows = 0; // For updates/inserts
        }
        public function fetch_assoc() {
            if ($this->pointer >= $this->num_rows) return null;
            $p = $this->pointer;
            $this->pointer++;
            
            // Mock data with both original and aliased keys for login compatibility
            if (strpos($this->sql, 'STAFF') !== false) {
                return [
                    'id' => 1, 'Staff_ID' => 1,
                    'pass' => 'password123', 'Staff_PassHash' => 'password123',
                    'role' => 'Admin', 'Role_Name' => 'Admin',
                    'name' => 'Admin User', 'Staff_Fname' => 'Admin',
                    'Staff_Email' => 'admin@kfc.ph', 'status' => 'Active', 'Staff_Status' => 'Active'
                ];
            }
            if (strpos($this->sql, 'CUSTOMER') !== false) {
                return [
                    'id' => 2, 'Cust_ID' => 2,
                    'pass' => 'password123', 'Cust_PassHash' => 'password123',
                    'role' => 'Customer', 'name' => 'John Doe', 'Cust_Fname' => 'John',
                    'Cust_Email' => 'john@test.com'
                ];
            }
            if (strpos($this->sql, 'BRANCH') !== false) return ['Brnch_ID' => 1, 'Brnch_Name' => 'BGC', 'Brnch_Status' => 'Y'];
            
            return [
                'Order_ID' => 1, 'Order_Num' => 'MOCK-100' . $p, 
                'Order_Status' => 'Preparing', 'Order_TotalAmt' => 500,
                'Brnch_Name' => 'BGC Main', 'Order_DateTime' => date('Y-m-d H:i:s')
            ];
        }
    };
}

?>
