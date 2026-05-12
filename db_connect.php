<?php
// db_connect.php - Configured for local XAMPP / MySQL
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username = "root";
$password = ""; // Your XAMPP password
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
        public $num_rows = 3;
        private $sql;
        private $pointer = 0;
        public function __construct($sql) { 
            $this->sql = strtoupper($sql); 
            if (strpos($this->sql, 'DISTINCT ITEM_CATEG') !== false) $this->num_rows = 5;
            if (strpos($this->sql, 'WHERE ITEM_CATEG') !== false) $this->num_rows = 2;
        }
        public function fetch_assoc() {
            if ($this->pointer >= $this->num_rows) return null;
            $p = $this->pointer;
            $this->pointer++;

            if (strpos($this->sql, 'BRANCH') !== false && strpos($this->sql, 'WHERE') === false) return ['Brnch_ID' => 1, 'Brnch_Name' => 'BGC High Street', 'Brnch_City' => 'Taguig', 'Brnch_Status' => 'Y', 'Brnch_Address' => 'High St.', 'Brnch_PhonNum' => '0917', 'Brnch_OpStart' => '09:00:00', 'Brnch_OpEnd' => '23:00:00'];
            
            if (strpos($this->sql, 'MENU_ITEM') !== false) {
                if (strpos($this->sql, 'DISTINCT ITEM_CATEG') !== false) {
                    $cats = ['Buckets', 'Chicken Meals', 'Snacks', 'Desserts', 'Drinks'];
                    return ['Item_Categ' => $cats[$p % count($cats)]];
                }
                $items = [
                    ['ID' => 1, 'Name' => '6pc Bucket Meal', 'Price' => 675, 'Cat' => 'Buckets', 'Img' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b4'],
                    ['ID' => 2, 'Name' => 'Chocolate Sundae', 'Price' => 45, 'Cat' => 'Desserts', 'Img' => 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7800'],
                    ['ID' => 3, 'Name' => 'Zinger Burger', 'Price' => 159, 'Cat' => 'Burgers & Sandwiches', 'Img' => 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d0']
                ];
                $item = $items[$p % count($items)];
                return [
                    'Item_ID' => $item['ID'], 
                    'Item_Name' => $item['Name'], 
                    'Item_Price' => $item['Price'], 
                    'Item_Categ' => $item['Cat'], 
                    'Item_IsAvail' => 'Y', 
                    'Item_Image' => $item['Img'],
                    'Item_Desc' => 'Delicious KFC signature recipe chicken buckets.'
                ];
            }
            if (strpos($this->sql, 'STAFF') !== false) return ['Staff_ID' => 1, 'Staff_Fname' => 'Admin', 'Staff_Lname' => 'KFC', 'Staff_Email' => 'admin@kfc.ph', 'Role_Name' => 'Admin', 'Staff_PassHash' => 'password123', 'Staff_Status' => 'Active'];
            if (strpos($this->sql, 'ORDER') !== false && strpos($this->sql, 'COUNT') !== false) return ['count' => 12];
            if (strpos($this->sql, 'ORDER') !== false) return [
                'Order_ID' => 1, 
                'Order_Num' => 'KFC-DEMO-' . $p, 
                'Order_Status' => 'Preparing', 
                'Order_TotalAmt' => 549.00, 
                'Order_DateTime' => date('Y-m-d H:i:s'), 
                'Brnch_Name' => 'BGC Global City', 
                'Cust_Fname' => 'Guest User'
            ];
            return null; // Return null instead of [] to stop loops correctly
        }
    };
}
?>
