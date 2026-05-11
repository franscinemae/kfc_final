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

            // Handle Email Filtering for Login simulation
            if (strpos($this->sql, 'WHERE') !== false) {
                if (strpos($this->sql, 'ADMIN@KFC.PH') !== false) {
                    return [
                        'id' => 1, 'pass' => 'password123', 'role' => 'Admin', 'name' => 'HQ Admin', 'branch_id' => 1, 'branch_name' => 'HQ', 'status' => 'Active',
                        'Staff_ID' => 1, 'Staff_Fname' => 'HQ', 'Staff_Lname' => 'Admin', 'Staff_Email' => 'admin@kfc.ph', 'Role_Name' => 'Admin', 'Staff_PassHash' => 'password123'
                    ];
                }
                if (strpos($this->sql, 'MANAGER@KFC.PH') !== false) {
                    return [
                        'id' => 2, 'pass' => 'password123', 'role' => 'Branch Manager', 'name' => 'Juan Manager', 'branch_id' => 1, 'branch_name' => 'BGC High Street', 'status' => 'Active',
                        'Staff_ID' => 2, 'Staff_Fname' => 'Juan', 'Staff_Lname' => 'Manager', 'Staff_Email' => 'manager@kfc.ph', 'Role_Name' => 'Branch Manager', 'Staff_PassHash' => 'password123'
                    ];
                }
                if (strpos($this->sql, 'KITCHEN@KFC.PH') !== false) {
                    return [
                        'id' => 3, 'pass' => 'password123', 'role' => 'Staff', 'name' => 'Kitchen Staff', 'branch_id' => 1, 'branch_name' => 'BGC High Street', 'status' => 'Active',
                        'Staff_ID' => 3, 'Staff_Fname' => 'Kitchen', 'Staff_Lname' => 'Staff', 'Staff_Email' => 'kitchen@kfc.ph', 'Role_Name' => 'Staff', 'Staff_PassHash' => 'password123'
                    ];
                }
                if (strpos($this->sql, 'RIDER@KFC.PH') !== false) {
                    return [
                        'id' => 4, 'pass' => 'password123', 'role' => 'Branch Rider', 'name' => 'Ricardo Rider', 'branch_id' => 1, 'branch_name' => 'BGC High Street', 'status' => 'Active',
                        'Staff_ID' => 4, 'Staff_Fname' => 'Ricardo', 'Staff_Lname' => 'Rider', 'Staff_Email' => 'rider@kfc.ph', 'Role_Name' => 'Branch Rider', 'Staff_PassHash' => 'password123'
                    ];
                }
                if (strpos($this->sql, 'USER@KFC.PH') !== false || strpos($this->sql, 'CUSTOMER') !== false) {
                     // Only return customer if we are NOT in the Staff check block
                     if (strpos($this->sql, 'CUSTOMER') !== false) {
                        return [
                            'id' => 10, 'pass' => 'password123', 'role' => 'Customer', 'name' => 'Francine',
                            'Cust_ID' => 10, 'Cust_Fname' => 'Francine', 'Cust_Lname' => 'User', 'Cust_Email' => 'user@kfc.ph', 'Cust_PassHash' => 'password123'
                        ];
                     }
                     // If it's the STAFF check looking for a customer email, return null to let index.php move to next check
                     return null;
                }
            }

            if (strpos($this->sql, 'BRANCH') !== false) return ['Brnch_ID' => 1, 'Brnch_Name' => 'BGC High Street', 'Brnch_City' => 'Taguig', 'Brnch_Status' => 'Y', 'Brnch_Address' => 'High St.', 'Brnch_PhonNum' => '0917'];
            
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
                    'Item_Image' => $item['Img']
                ];
            }
            if (strpos($this->sql, 'ORDER') !== false && strpos($this->sql, 'COUNT') !== false) return ['count' => 12, 'c' => 12];
            if (strpos($this->sql, 'ORDER') !== false) return ['Order_ID' => 1, 'Order_Num' => 'KFC-DEMO', 'Order_Status' => 'Received', 'Order_TotalAmt' => 500, 'Order_DateTime' => date('Y-m-d H:i:s'), 'Brnch_Name' => 'BGC', 'Cust_Fname' => 'Francine'];
            return [];
        }
    };
}
?>
