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
// Global Assets Configuration for KFC PH Delivery Platform
$PAGE_ASSETS = [
    'logo' => 'https://logos-world.net/wp-content/uploads/2020/04/KFC-Logo.png',
    'hero_img' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Static/HomeBanner/Buckets.jpg',
    'colonel_icon' => 'https://cdn-icons-png.flaticon.com/512/732/732240.png',
    'fallback_img' => 'https://cdn-icons-png.flaticon.com/512/135/135161.png',
    
    // Featured Items
    'item_chicken' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Chicken-Meals.jpg',
    'item_zinger' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Items/Zinger.png',
    'item_loaded' => 'https://www.kfc.com.ph/en/menu/fully_loaded_meal',
    
    // Categories
    'cat_buckets' => 'pics/6pcs bucket.jpg',             
    'cat_chicken' => 'pics/1pc chicken.jpg',
    'cat_burgers' => 'pics/zinger burger.jpg',
    'cat_snacks' => 'pics/CF-LARGE.jpg',
    'cat_drinks' => 'pics/fizz.jpg'
];

 


$ITEM_PICS_MAP = [
    '6-PC BUCKET' => 'pics/6pcs bucket.jpg',
    '8-PC BUCKET' => 'pics/8pcs bucket.jpg',
    '10-PC BUCKET' => 'pics/10pcs.jpg',
    '1-PC CHICKEN COMBO' => 'pics/1pc chicken.jpg',
    '2-PC CHICKEN COMBO' => 'pics/2pcs chicken.jpg',
    'ZINGER BURGER' => 'pics/zinger burger.jpg',
    'FAMOUS BOWL' => 'pics/FAMBOWL.jpg',
    'LARGE FRIES' => 'pics/CF-LARGE.jpg',
    'CHICKEN STEAK MEAL'=> 'pics/steak meal.jpg',
    'TWISTER' => 'pics/twister.jpg',
    'ICED TEA' => 'pics/ice tea.jpg',
    'REAL MANGO FIZZ' => 'pics/fizz.jpg',
    'FULLY LOADED BOX' => 'pics/fully.jpg',
    'FULLY LOADED MEAL' => 'pics/fully.jpg',
    'CHOCOLATE SUNDAE' => 'pics/SUNDAECHOC.jpg',
    'BROWNIE' => 'pics/brownie.jpg',
    'EGG TART' => 'pics/egg tart.jpeg',
    'BUCKET OF FRIES' => 'pics/bfries.jpg'

];

$GLOBALS['PAGE_ASSETS'] = $PAGE_ASSETS;
$GLOBALS['ITEM_PICS_MAP'] = $ITEM_PICS_MAP;

// Try MySQL Connection
try {
    $conn = @new mysqli($servername, $username, $password, $dbname, $port);
    if ($conn && !$conn->connect_error) {
        $conn->set_charset("utf8mb4");
        $db_active = true;
        
        // Auto-migration: ensure customization requirement columns exist
        $cols = [
            'Item_Req_Recipe' => "VARCHAR(1) DEFAULT 'N'",
            'Item_Req_Sides' => "VARCHAR(1) DEFAULT 'N'",
            'Item_Req_Drinks' => "VARCHAR(1) DEFAULT 'N'"
        ];
        foreach ($cols as $colName => $def) {
            $check = $conn->query("SHOW COLUMNS FROM MENU_ITEM LIKE '$colName'");
            if ($check && $check->num_rows == 0) {
                $conn->query("ALTER TABLE MENU_ITEM ADD COLUMN `$colName` $def");
            }
        }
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

function resolveItemImage($img_val, $item_name_raw = '') {
    $item_name_up = strtoupper((string)$item_name_raw);
    
    // Check if db image is defined and has valid path
    if (!empty($img_val)) {
        $img_val = (string)$img_val;
        if (strpos($img_val, 'http') === 0 || strpos($img_val, 'pics/') === 0 || strpos($img_val, 'uploads/') === 0) {
            return $img_val;
        }
        if (strpos($img_val, '/pics/') === 0 || strpos($img_val, '/uploads/') === 0) {
            return ltrim($img_val, '/');
        }
        // Check local directories relative to the root
        if (file_exists(__DIR__ . '/pics/' . $img_val)) {
            return 'pics/' . $img_val;
        }
        if (file_exists(__DIR__ . '/uploads/' . $img_val)) {
            return 'uploads/' . $img_val;
        }
        if (file_exists(__DIR__ . '/' . $img_val)) {
            return $img_val;
        }
        return $img_val;
    }
    
    // Priority 2: Use mapping
    if (!empty($item_name_up) && isset($GLOBALS['ITEM_PICS_MAP'][$item_name_up])) {
        return $GLOBALS['ITEM_PICS_MAP'][$item_name_up];
    }
    
    // Priority 3: Fallback smart mapping
    if (!empty($item_name_raw)) {
        $lower_name = strtolower((string)$item_name_raw);
        if (strpos($lower_name, 'chicken') !== false) return $GLOBALS['PAGE_ASSETS']['item_chicken'];
        if (strpos($lower_name, 'burger') !== false || strpos($lower_name, 'zinger') !== false) return $GLOBALS['PAGE_ASSETS']['item_zinger'];
        if (strpos($lower_name, 'bucket') !== false) return $GLOBALS['PAGE_ASSETS']['item_chicken'];
    }
    
    return $GLOBALS['PAGE_ASSETS']['fallback_img'];
}

?>
