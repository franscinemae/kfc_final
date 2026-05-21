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
    'logo' => 'logo.png', 
    'hero_img' => 'colonel.png',
    'colonel_icon' => 'colonel1.webp',
    'fallback_img' => 'colonel.png',
    
    // Featured Items
    'item_chicken' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Chicken-Meals.jpg',
    'item_zinger' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Items/Zinger.png',
    'item_loaded' => 'fully.jpg',

    // Categories
    'cat_buckets' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Buckets.jpg',             
    'cat_chicken' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Chicken-Meals.jpg',
    'cat_burgers' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Burgers-Sandwiches.jpg',
    'cat_snacks' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Snacks.jpg',
    'cat_drinks' => 'https://www.kfc.com.ph/Content/OnlineOrderingImages/Menu/Category/Banner/Drinks.jpg'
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
    'EGG TART' => 'pics/egg tart.jpeg'
];

$GLOBALS['PAGE_ASSETS'] = $PAGE_ASSETS;
$GLOBALS['ITEM_PICS_MAP'] = $ITEM_PICS_MAP;

// Auto-copy images from root to pics/ if pics/ has missing files
$images_to_copy = [
    '10pcs.jpg', '1pc chicken.jpg', '2pcs chicken.jpg', '6pcs bucket.jpg', '8pcs bucket.jpg',
    'CF-LARGE.jpg', 'FAMBOWL.jpg', 'SUNDAECHOC.jpg', 'bfries.jpg', 'brownie.jpg', 'caramel.jpg',
    'chicken steak-1.jpg', 'chicken steak.jpg', 'choco cake.jpg', 'colonel.png', 'colonel1.webp',
    'egg tart.jpeg', 'fizz.jpg', 'fully.jpg', 'hero.png', 'hotshots.jpg', 'ice tea.jpg', 'kuya.jpg',
    'logo.png', 'pickup.png', 'steak meal.jpg', 'strawberry.jpg', 'twister.jpg', 'zinger burger.jpg'
];
if (!is_dir(__DIR__ . '/pics')) {
    @mkdir(__DIR__ . '/pics', 0777, true);
}
foreach ($images_to_copy as $img) {
    $src = __DIR__ . '/' . $img;
    $dst = __DIR__ . '/pics/' . $img;
    if (file_exists($src) && !file_exists($dst)) {
        @copy($src, $dst);
    }
}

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
            'Item_Req_Drinks' => "VARCHAR(1) DEFAULT 'N'",
            'Item_Brnch_ID' => "INT DEFAULT NULL"
        ];
        foreach ($cols as $colName => $def) {
            $check = $conn->query("SHOW COLUMNS FROM MENU_ITEM LIKE '$colName'");
            if ($check && $check->num_rows == 0) {
                $conn->query("ALTER TABLE MENU_ITEM ADD COLUMN `$colName` $def");
            }
        }

        // Data migration: assign and duplicate menu items for branches if they are global
        $check_null = $conn->query("SELECT COUNT(*) as cnt FROM MENU_ITEM WHERE Item_Brnch_ID IS NULL");
        if ($check_null) {
            $row_null = $check_null->fetch_assoc();
            if (isset($row_null['cnt']) && $row_null['cnt'] > 0) {
                // Get all active branch IDs
                $br_res = $conn->query("SELECT Brnch_ID FROM BRANCH ORDER BY Brnch_ID ASC");
                $branches = [];
                if ($br_res) {
                    while ($br = $br_res->fetch_assoc()) {
                        $branches[] = (int)$br['Brnch_ID'];
                    }
                }
                
                if (!empty($branches)) {
                    $first_branch_id = $branches[0];
                    // Assign all null items to the first branch
                    $conn->query("UPDATE MENU_ITEM SET Item_Brnch_ID = $first_branch_id WHERE Item_Brnch_ID IS NULL");
                    
                    // For every other branch, duplicate the items so they have their own full copy
                    for ($i = 1; $i < count($branches); $i++) {
                        $target_br_id = $branches[$i];
                        // Check if this other branch already has items
                        $check_target = $conn->query("SELECT COUNT(*) as cnt FROM MENU_ITEM WHERE Item_Brnch_ID = $target_br_id");
                        $target_cnt = 0;
                        if ($check_target) {
                            $tc_row = $check_target->fetch_assoc();
                            $target_cnt = (int)$tc_row['cnt'];
                        }
                        if ($target_cnt === 0) {
                            // Copy all items from first_branch_id to target_br_id
                            $all_first_items = $conn->query("SELECT * FROM MENU_ITEM WHERE Item_Brnch_ID = $first_branch_id");
                            if ($all_first_items) {
                                while ($item = $all_first_items->fetch_assoc()) {
                                    $name = $conn->real_escape_string($item['Item_Name']);
                                    $categ = $conn->real_escape_string($item['Item_Categ']);
                                    $desc = $conn->real_escape_string($item['Item_Desc']);
                                    $price = (float)$item['Item_Price'];
                                    $avail = $conn->real_escape_string($item['Item_IsAvail']);
                                    $image = $conn->real_escape_string($item['Item_Image']);
                                    $recipe = $conn->real_escape_string($item['Item_Req_Recipe']);
                                    $sides = $conn->real_escape_string($item['Item_Req_Sides']);
                                    $drinks = $conn->real_escape_string($item['Item_Req_Drinks']);
                                    
                                    $conn->query("
                                        INSERT INTO MENU_ITEM (Item_Name, Item_Categ, Item_Desc, Item_Price, Item_IsAvail, Item_Image, Item_Req_Recipe, Item_Req_Sides, Item_Req_Drinks, Item_Brnch_ID)
                                        VALUES ('$name', '$categ', '$desc', $price, '$avail', '$image', '$recipe', '$sides', '$drinks', $target_br_id)
                                    ");
                                }
                            }
                        }
                    }
                }
            }
        }
        // Auto-approve and activate any staff that are marked as 'Pending Approval'
        $conn->query("UPDATE STAFF SET Staff_Status = 'Available' WHERE Staff_Status = 'Pending Approval' AND Staff_Role_ID = 4");
        $conn->query("UPDATE STAFF SET Staff_Status = 'Active' WHERE Staff_Status = 'Pending Approval' AND Staff_Role_ID != 4");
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
    $item_name_up = strtoupper(trim((string)$item_name_raw));
    
    // Check if there is an exact or partial name match in root files first for smart fallback
    $clean_raw_lower = str_replace(' ', '', strtolower((string)$item_name_raw));
    $root_files = [
        '10pcs.jpg', '1pc chicken.jpg', '2pcs chicken.jpg', '6pcs bucket.jpg', '8pcs bucket.jpg',
        'CF-LARGE.jpg', 'FAMBOWL.jpg', 'SUNDAECHOC.jpg', 'bfries.jpg', 'brownie.jpg', 'caramel.jpg',
        'chicken steak-1.jpg', 'chicken steak.jpg', 'choco cake.jpg', 'egg tart.jpeg', 'fizz.jpg',
        'fully.jpg', 'hotshots.jpg', 'ice tea.jpg', 'steak meal.jpg', 'strawberry.jpg', 'twister.jpg', 'zinger burger.jpg'
    ];
    
    // Priority 1: Use direct or substring mapping from $ITEM_PICS_MAP
    if (!empty($item_name_up)) {
        $mapped_val = null;
        if (isset($GLOBALS['ITEM_PICS_MAP'][$item_name_up])) {
            $mapped_val = $GLOBALS['ITEM_PICS_MAP'][$item_name_up];
        } else {
            foreach ($GLOBALS['ITEM_PICS_MAP'] as $key => $path) {
                if (strpos($item_name_up, $key) !== false || strpos($key, $item_name_up) !== false) {
                    $mapped_val = $path;
                    break;
                }
            }
        }
        if ($mapped_val !== null) {
            if (file_exists(__DIR__ . '/' . $mapped_val)) {
                return $mapped_val;
            }
            if (strpos($mapped_val, 'pics/') === 0) {
                $no_prefix = substr($mapped_val, 5);
                if (file_exists(__DIR__ . '/' . $no_prefix)) {
                    return $no_prefix;
                }
            }
            if (strpos($mapped_val, 'uploads/') === 0) {
                $no_prefix = substr($mapped_val, 8);
                if (file_exists(__DIR__ . '/' . $no_prefix)) {
                    return $no_prefix;
                }
            }
            return $mapped_val;
        }
    }
    
    // Priority 2: Fallback close lookup in actual root files
    if (!empty($clean_raw_lower)) {
        foreach ($root_files as $r_file) {
            $r_clean = str_replace(' ', '', strtolower(pathinfo($r_file, PATHINFO_FILENAME)));
            if (!empty($r_clean) && (strpos($clean_raw_lower, $r_clean) !== false || strpos($r_clean, $clean_raw_lower) !== false)) {
                return $r_file;
            }
        }
    }
    
    // Priority 3: Check if db image is defined and has valid path/URL
    if (!empty($img_val)) {
        $img_val = (string)$img_val;
        if (strpos($img_val, 'http') === 0 || strpos($img_val, 'pics/') === 0 || strpos($img_val, 'uploads/') === 0) {
            // If the prefix starts with pics/ but the actual file is at the root directory
            if (strpos($img_val, 'pics/') === 0) {
                $no_prefix = substr($img_val, 5);
                if (file_exists(__DIR__ . '/' . $no_prefix) && !file_exists(__DIR__ . '/pics/' . $no_prefix)) {
                    return $no_prefix;
                }
            }
            if (strpos($img_val, 'uploads/') === 0) {
                $no_prefix = substr($img_val, 8);
                if (file_exists(__DIR__ . '/' . $no_prefix) && !file_exists(__DIR__ . '/uploads/' . $no_prefix)) {
                    return $no_prefix;
                }
            }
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
    
    // Fallback smart URLs
    if (!empty($item_name_raw)) {
        $lower_name = strtolower((string)$item_name_raw);
        if (strpos($lower_name, 'chicken') !== false) return $GLOBALS['PAGE_ASSETS']['item_chicken'];
        if (strpos($lower_name, 'burger') !== false || strpos($lower_name, 'zinger') !== false) return $GLOBALS['PAGE_ASSETS']['item_zinger'];
        if (strpos($lower_name, 'bucket') !== false) return $GLOBALS['PAGE_ASSETS']['item_chicken'];
    }
    
    return $GLOBALS['PAGE_ASSETS']['fallback_img'];
}

?>
