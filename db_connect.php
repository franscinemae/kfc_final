<?php
// db_connect.php - Configured for local XAMPP / MySQL
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username = "root";
$password = "Cine92004"; // Your XAMPP password
$dbname = "kfc_delivery";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception($conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    $db_active = true;
} catch (Exception $e) {
    $db_active = false;
    $db_error = $e->getMessage();
}

function safeEscape($str) {
    global $conn, $db_active;
    if ($db_active) return mysqli_real_escape_string($conn, $str);
    return addslashes($str);
}

function executeQuery($sql) {
    global $conn, $db_active;
    
    // If local MySQL is active, use real queries
    if ($db_active) {
        $result = $conn->query($sql);
        if (!$result && stripos($sql, 'SELECT') === 0) {
            // Handle error silently or log it
            return new class { public $num_rows = 0; public function fetch_assoc() { return null; } };
        }
        return $result;
    }

    // PREVIEW FALLBACK: Returns mock data so you can see the UI design here
    return new class($sql) {
        public $num_rows = 1;
        private $sql;
        private $pointer = 0;
        public function __construct($sql) { $this->sql = strtoupper($sql); }
        public function fetch_assoc() {
            if ($this->pointer > 0) return null;
            $this->pointer++;
            if (strpos($this->sql, 'BRANCH') !== false) return ['Brnch_ID' => 1, 'Brnch_Name' => 'BGC High Street', 'Brnch_City' => 'Taguig', 'Brnch_Status' => 'Y', 'Brnch_Address' => 'High St.', 'Brnch_PhonNum' => '0917'];
            if (strpos($this->sql, 'MENU_ITEM') !== false) return ['Item_ID' => 1, 'Item_Name' => '6pc Bucket Meal', 'Item_Price' => 499, 'Item_Categ' => 'Chicken', 'Item_IsAvail' => 'Y', 'Item_Image' => '🍗'];
            if (strpos($this->sql, 'STAFF') !== false) return ['Staff_ID' => 1, 'Staff_Fname' => 'Admin', 'Staff_Lname' => 'KFC', 'Staff_Email' => 'admin@kfc.ph', 'Role_Name' => 'Admin', 'Staff_PassHash' => 'password123'];
            if (strpos($this->sql, 'ORDER') !== false && strpos($this->sql, 'COUNT') !== false) return ['count' => 12];
            if (strpos($this->sql, 'ORDER') !== false) return ['Order_ID' => 1, 'Order_Num' => 'KFC-DEMO', 'Order_Status' => 'Received', 'Order_TotalAmt' => 500, 'Order_DateTime' => date('Y-m-d H:i:s'), 'Brnch_Name' => 'BGC', 'Cust_Fname' => 'Guest'];
            return [];
        }
    };
}
?>
