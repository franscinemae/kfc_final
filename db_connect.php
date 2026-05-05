<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$servername = "localhost";
$username = "root";
$password = ""; // Change this if your XAMPP MySQL has a password
$dbname = "kfc_delivery";

try {
    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
} catch (Exception $e) {
    $db_error = $e->getMessage();
    // We show a discrete warning for developers instead of killing the app
    $conn_warning = "
    <div style='background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; padding: 10px 20px; font-size: 11px; font-family: sans-serif; position: fixed; bottom: 10px; right: 10px; z-index: 10000; border-radius: 10px; shadow: lg;'>
        <b>PREVIEW MODE:</b> Local MySQL not found ($db_error). Running with demo data. <br>
        <i>To use real data, run in XAMPP with database 'kfc_delivery'.</i>
    </div>";
}

// Ensure the connection uses UTF-8 if connected
if (isset($conn) && $conn && !$conn->connect_error) {
    $conn->set_charset("utf8mb4");
}

// Function to safely escape strings
if (!function_exists('safeEscape')) {
    function safeEscape($str) {
        global $conn;
        if ($conn && !$conn->connect_error) {
            return mysqli_real_escape_string($conn, $str);
        }
        return addslashes($str);
    }
}

// Function to safely execute queries
if (!function_exists('executeQuery')) {
    function executeQuery($sql) {
        global $conn, $db_error;
        
        // If DB is down, return mock results so the UI can be previewed
        if (isset($db_error) || !$conn) {
            return new class($sql) {
                public $num_rows = 1;
                private $sql;
                private $pointer = 0;
                public function __construct($sql) { $this->sql = strtoupper($sql); }
                public function fetch_assoc() {
                    if ($this->pointer > 0) return null;
                    $this->pointer++;
                    if (strpos($this->sql, 'BRANCH') !== false) return ['Brnch_ID' => 1, 'Brnch_Name' => 'BGC High Street (Demo)', 'Brnch_City' => 'Taguig'];
                    if (strpos($this->sql, 'MENU_ITEM') !== false) return ['Item_Name' => '6pc Bucket Meal', 'Item_Price' => 499, 'Item_Categ' => 'Chicken', 'Item_Desc' => 'Original Recipe Chicken', 'Item_Image' => '🍗', 'Item_IsAvail' => 'Y'];
                    if (strpos($this->sql, 'STAFF') !== false) return ['Staff_Fname' => 'Admin', 'Staff_Lname' => 'User', 'Staff_Email' => 'admin@kfc.ph', 'Role_Name' => 'Admin', 'Brnch_Name' => 'BGC High Street', 'Staff_PassHash' => 'password123'];
                    if (strpos($this->sql, 'ORDER') !== false && strpos($this->sql, 'SUM') !== false) return ['total' => 45000];
                    if (strpos($this->sql, 'ORDER') !== false) return ['Order_Num' => 'KFC-8822', 'Order_Status' => 'Received', 'Order_TotalAmt' => 500, 'Order_DateTime' => date('Y-m-d H:i:s'), 'Brnch_Name' => 'BGC High Street', 'Order_Num' => 'KFC001', 'Order_Cust_ID' => 1];
                    if (strpos($this->sql, 'PROMOTION') !== false) return ['Promo_Code' => 'FINGERLICKIN', 'Promo_DiscType' => 'Percentage', 'Promo_EndDate' => '2025-12-31'];
                    return [];
                }
            };
        }

        $result = $conn->query($sql);
        if (!$result) {
            die("Query failed: " . $conn->error . " | SQL: " . $sql);
        }
        return $result;
    }
}

if (isset($conn_warning)) echo $conn_warning;
?>
