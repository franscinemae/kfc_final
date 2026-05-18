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

// Global Assets Configuration for KgiFC PH Delivery Platform
$PAGE_ASSETS = [
    'logo' => 'https://logos-world.net/wp-content/uploads/2020/04/KFC-Logo.png',
    'hero_img' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Static/HomeBanner/Buckets.jpg',
    'colonel_icon' => 'https://cdn-icons-png.flaticon.com/512/732/732240.png',
    'fallback_img' => 'https://cdn-icons-png.flaticon.com/512/135/135161.png',
    
    // Featured Items
    'item_chicken' => 'https://www.kfc.com.ph/en/menu/1-pc_chicken_combo', // Note: Needs actual image link but setting logical placeholders
    'item_zinger' => 'https://www.kfc.com.ph/en/menu/zinger_burger',
    'item_loaded' => 'https://www.kfc.com.ph/en/menu/fully_loaded_meal',
    
    // Categories
    'cat_buckets' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Buckets.jpg',             
    'cat_chicken' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Chicken-Meals.jpg',
    'cat_burgers' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Burgers-Sandwiches.jpg',
    'cat_snacks' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Snacks.jpg',
    'cat_drinks' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Drinks.jpg'
];

$ITEM_PICS_MAP = [
    '6-PC BUCKET' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Items/6pcBucket.png',
    '8-PC BUCKET' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Items/8pcBucket.png',
    'ZINGER BURGER' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Items/Zinger.png',
    'FAMOUS BOWL' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Items/FamousBowl.png',
    'LARGE FRIES' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Items/LargeFries.png'
];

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
    $mysql_error = $e->getMessage();
}

// Display error if not active and we are in a browser
if (!$db_active && !isset($DB_SILENT)) {
    echo "<!-- DATABASE CONNECTION ERROR: $mysql_error -->";
    if (isset($_SERVER['REQUEST_URI']) && (strpos($_SERVER['REQUEST_URI'], 'index.php') !== false || strpos($_SERVER['REQUEST_URI'], 'login.php') !== false || strpos($_SERVER['REQUEST_URI'], 'register.php') !== false)) {
        echo "<div style='background:#E4002B; color:white; padding:15px; text-align:center; font-family:sans-serif; position:fixed; top:0; left:0; width:100%; z-index:9999; font-weight:bold; box-shadow:0 4px 10px rgba(0,0,0,0.3)'>
                ⚠️ DATABASE DISCONNECTED: Please check if XAMPP MySQL is started and database '$dbname' exists. <br>
                <small style='opacity:0.8'>Error: $mysql_error</small>
              </div>";
    }
}

function safeEscape($str) {
    global $conn, $db_active;
    if (!$db_active) return addslashes($str);
    return mysqli_real_escape_string($conn, $str);
}

function executeQuery($sql) {
    global $conn, $db_active;
    
    if (!$db_active) {
        // If trying to modify data but DB is inactive, throw error to prevent fake success
        if (stripos(trim($sql), 'INSERT') === 0 || stripos(trim($sql), 'UPDATE') === 0 || stripos(trim($sql), 'DELETE') === 0) {
            die("<div style='background:white; color:red; padding:20px; border:2px solid red; margin:20px; border-radius:10px; font-family:sans-serif;'>
                    <h2 style='margin-top:0'>Database Operation Failed</h2>
                    <p>Cannot save data because the database connection is not active.</p>
                    <p><b>Required Database:</b> kfc_delivery</p>
                    <p><b>SQL attempted:</b> <code>" . htmlspecialchars($sql) . "</code></p>
                    <hr>
                    <p>Please ensure you have created the database in phpMyAdmin and the Table 'CUSTOMER' exists.</p>
                 </div>");
        }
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
