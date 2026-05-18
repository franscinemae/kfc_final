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

// Global Assets Configuration for KFC PH Delivery Platform
$PAGE_ASSETS = [
    'logo' => 'pics/logo.png',
    'hero_img' => 'pics/buckets.jpg',
    'colonel_icon' => 'pics/buckets.jpg',
    'fallback_img' => 'pics/1pc chicken.jpg',
    
    // Featured Items
    'item_chicken' => 'pics/1pc chicken.jpg',
    'item_zinger' => 'pics/zinger burger.jpg',
    'item_loaded' => 'pics/fully.jpg',
    
    // Categories
    'cat_buckets' => 'pics/buckets.jpg',             
    'cat_chicken' => 'pics/1pc chicken.jpg',
    'cat_burgers' => 'pics/zinger burger.jpg',
    'cat_snacks' => 'pics/CF-LARGE.jpg',
    'cat_drinks' => 'pics/fizz.jpg'
];

$ITEM_PICS_MAP = [
    '6-PC BUCKET MEAL' => 'pics/6pcs bucket.jpg',
    '6-PC BUCKET COMBO' => 'pics/6pcs bucket.jpg',
    '8-PC BUCKET MEAL' => 'pics/8pcs bucket.jpg',
    '8-PC BUCKET COMBO' => 'pics/8pcs bucket.jpg',
    '10-PC BUCKET MEAL' => 'pics/10pcs.jpg',
    'ZINGER BURGER' => 'pics/zinger burger.jpg',
    'GARLIC BUTTER TWISTER' => 'pics/zinger burger.jpg',
    'FAMOUS BOWL' => 'pics/FAMBOWL.jpg',
    '1PC CHICKEN MEAL' => 'pics/1pc chicken.jpg',
    '2PC CHICKEN MEAL' => 'pics/2pcs chicken.jpg',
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
