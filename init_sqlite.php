<?php
// init_sqlite.php - RUN ONCE TO SETUP PREVIEW DB
$db_file = __DIR__ . '/kfc_delivery.sqlite';
$db = new PDO('sqlite:' . $db_file);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$schema = "
CREATE TABLE IF NOT EXISTS BRANCH (
    Brnch_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Brnch_Name TEXT,
    Brnch_Address TEXT,
    Brnch_City TEXT,
    Brnch_PhonNum TEXT,
    Brnch_OpStart TEXT,
    Brnch_OpEnd TEXT,
    Brnch_IsLateNight TEXT DEFAULT 'N',
    Brnch_Weather_Void INTEGER DEFAULT 0,
    Brnch_Status TEXT DEFAULT 'Y'
);

CREATE TABLE IF NOT EXISTS ROLE (
    Role_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Role_Name TEXT
);

CREATE TABLE IF NOT EXISTS STAFF (
    Staff_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Staff_Brnch_ID INTEGER,
    Staff_Role_ID INTEGER,
    Staff_Fname TEXT,
    Staff_Lname TEXT,
    Staff_Email TEXT UNIQUE,
    Staff_Phone TEXT,
    Staff_PassHash TEXT,
    Staff_RegisDate TEXT,
    Staff_AccStatus TEXT DEFAULT 'Active',
    Staff_Status TEXT DEFAULT 'Active'
);

CREATE TABLE IF NOT EXISTS CUSTOMER (
    Cust_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Cust_Fname TEXT,
    Cust_Lname TEXT,
    Cust_Email TEXT UNIQUE,
    Cust_Phone TEXT,
    Cust_PassHash TEXT,
    Cust_RegisDate TEXT,
    Cust_AccStatus TEXT DEFAULT 'Active',
    Cust_LoyaltyPoints INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS CUSTOMER_ADDRESS (
    Addr_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Addr_Cust_ID INTEGER,
    Addr_Label TEXT,
    Addr_Street TEXT,
    Addr_Brgy TEXT,
    Addr_City TEXT,
    Addr_IsDflt TEXT DEFAULT 'N'
);

CREATE TABLE IF NOT EXISTS MENU_ITEM (
    Item_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Item_Name TEXT,
    Item_Categ TEXT,
    Item_Desc TEXT,
    Item_Price REAL,
    Item_IsAvail TEXT DEFAULT 'Y',
    Item_Image TEXT
);

CREATE TABLE IF NOT EXISTS `ORDER` (
    Order_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Order_Cust_ID INTEGER,
    Order_Brnch_ID INTEGER,
    Order_Addr_ID INTEGER,
    Order_Staff_ID INTEGER,
    Order_Rider_Name TEXT,
    Order_Num TEXT UNIQUE,
    Order_DateTime TEXT DEFAULT CURRENT_TIMESTAMP,
    Order_Status TEXT DEFAULT 'Received',
    Order_Subtotal REAL,
    Order_DelFee REAL DEFAULT 49.00,
    Order_DiscAmt REAL DEFAULT 0,
    Order_TotalAmt REAL,
    Order_PromoCode TEXT,
    Order_Instruction TEXT,
    Order_IsExtrWthr TEXT DEFAULT 'N',
    Order_Payment_Method TEXT DEFAULT 'Cash',
    Order_Payment_Status TEXT DEFAULT 'Unpaid'
);

CREATE TABLE IF NOT EXISTS ORDER_ITEM (
    OItem_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    OItem_Order_ID INTEGER,
    OItem_Item_ID INTEGER,
    OItem_Qty INTEGER,
    OItem_UnitPrice REAL,
    OItem_Subtotal REAL,
    OItem_Options TEXT,
    OItem_Instructions TEXT
);

CREATE TABLE IF NOT EXISTS ORDER_STATUS_LOG (
    Log_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Log_Order_ID INTEGER,
    Log_Status TEXT,
    Log_DateTime TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS DELIVERY (
    Dlvry_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Dlvry_Order_ID INTEGER,
    Dlvry_Staff_ID INTEGER,
    Dlvry_PickupTm TEXT,
    Dlvry_CompleteTm TEXT,
    Dlvry_Status TEXT,
    Dlvry_IssueRrpt TEXT DEFAULT 'N',
    Dlvry_IssueDesc TEXT,
    Dlvry_EstTime TEXT
);

CREATE TABLE IF NOT EXISTS PAYMENT (
    Pay_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Pay_Order_ID INTEGER,
    Pay_Method TEXT,
    Pay_Amount REAL,
    Pay_TransacID TEXT,
    Pay_DateTime TEXT DEFAULT CURRENT_TIMESTAMP,
    Pay_RefundAmt REAL DEFAULT 0.00,
    Pay_Status TEXT
);

CREATE TABLE IF NOT EXISTS FEEDBACK (
    Fdbk_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Fdbk_Order_ID INTEGER,
    Fdbk_Cust_ID INTEGER,
    Fdbk_Staff_ID INTEGER,
    Fdbk_Type TEXT,
    Fdbk_Rating INTEGER,
    Fdbk_Desc TEXT,
    Fdbk_DateTime TEXT DEFAULT CURRENT_TIMESTAMP,
    Fdbk_Status TEXT DEFAULT 'Pending',
    Fdbk_Notes TEXT
);

CREATE TABLE IF NOT EXISTS PROMOTION (
    Promo_ID INTEGER PRIMARY KEY AUTOINCREMENT,
    Promo_Code TEXT UNIQUE,
    Promo_DiscType TEXT,
    Promo_DiscVal REAL,
    Promo_MinAmt REAL,
    Promo_StartDate TEXT,
    Promo_EndDate TEXT
);
";

$db->exec($schema);

// Migrations for existing tables
function ensureColumn($db, $table, $column, $definition) {
    $found = false;
    try {
        $q = $db->query("PRAGMA table_info(`$table`)");
        $cols = $q->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            if (strtolower($col['name']) === strtolower($column)) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            $db->exec("ALTER TABLE `$table` ADD COLUMN $column $definition");
        }
    } catch (Exception $e) {
        // Fallback or silent fail if table itself doesn't exist yet
    }
}

ensureColumn($db, 'ORDER', 'Order_Staff_ID', 'INTEGER');
ensureColumn($db, 'ORDER', 'Order_Rider_Name', 'TEXT');
ensureColumn($db, 'ORDER', 'Order_DelFee', "REAL DEFAULT 49.00");
ensureColumn($db, 'ORDER', 'Order_TotalAmt', 'REAL');
ensureColumn($db, 'ORDER', 'Order_Instruction', 'TEXT');
ensureColumn($db, 'ORDER', 'Order_IsExtrWthr', "TEXT DEFAULT 'N'");
ensureColumn($db, 'ORDER', 'Order_Payment_Method', "TEXT DEFAULT 'Cash'");
ensureColumn($db, 'ORDER', 'Order_Payment_Status', "TEXT DEFAULT 'Unpaid'");

ensureColumn($db, 'ORDER_ITEM', 'OItem_Options', 'TEXT');
ensureColumn($db, 'ORDER_ITEM', 'OItem_Instructions', 'TEXT');

ensureColumn($db, 'DELIVERY', 'Dlvry_EstTime', 'TEXT');

ensureColumn($db, 'PAYMENT', 'Pay_TransacID', 'TEXT');
ensureColumn($db, 'PAYMENT', 'Pay_RefundAmt', "REAL DEFAULT 0.00");

ensureColumn($db, 'FEEDBACK', 'Fdbk_Staff_ID', 'INTEGER');
ensureColumn($db, 'STAFF', 'Staff_AccStatus', "TEXT DEFAULT 'Active'");
ensureColumn($db, 'CUSTOMER', 'Cust_AccStatus', "TEXT DEFAULT 'Active'");

// Seed basic data if empty
$count = $db->query("SELECT COUNT(*) FROM ROLE")->fetchColumn();
if ($count == 0) {
    // Roles
    $db->exec("INSERT INTO ROLE (Role_ID, Role_Name) VALUES (1, 'Admin'), (2, 'Branch Manager'), (3, 'Staff'), (4, 'Branch Rider')");
    
    // Branches
    $db->exec("INSERT INTO BRANCH (Brnch_ID, Brnch_Name, Brnch_Address, Brnch_City, Brnch_PhonNum, Brnch_OpStart, Brnch_OpEnd, Brnch_LNDelivery, Brnch_Status) VALUES 
        (1, 'BGC High Street', '7th Ave, BGC', 'Taguig', '09171234567', '09:00:00', '23:00:00', 'Y', 'Y'), 
        (2, 'Makati Ave', 'Ayala Center, Makati', 'Makati', '09177654321', '10:00:00', '21:00:00', 'Y', 'Y')");
    
    // Staff/Users
    $h_pass = password_hash('password123', PASSWORD_DEFAULT);
    $db->exec("INSERT INTO STAFF (Staff_ID, Staff_Brnch_ID, Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_PassHash, Staff_RegisDate, Staff_Status) VALUES 
        (1, 1, 1, 'Admin', 'KFC', 'admin@kfc.ph', '$h_pass', '2024-01-01', 'Active'),
        (2, 1, 2, 'Juan', 'Dela Cruz', 'manager@kfc.ph', '$h_pass', '2024-01-01', 'Active'),
        (4, 1, 4, 'Ricardo', 'Rider', 'rider@kfc.ph', '$h_pass', '2024-01-01', 'Active'),
        (5, 1, 3, 'brody', 'patual', 'brody@gmail.com', '$h_pass', '2024-01-01', 'Active'),
        (6, 2, 2, 'kristine', 'namocatcat', 'kristine@gmail.com', '$h_pass', '2024-01-01', 'Active'),
        (7, 2, 4, 'francis', 'ramirez', 'fran.cisemacon@gmail.com', '$h_pass', '2024-01-01', 'Active'),
        (8, 2, 3, 'camela', 'patual', 'camela@gmail.com', '$h_pass', '2024-01-01', 'Active')
    ");

    // Default Customer
    $db->exec("INSERT INTO CUSTOMER (Cust_ID, Cust_Fname, Cust_Lname, Cust_Email, Cust_Phone, Cust_PassHash, Cust_RegisDate, Cust_LoyaltyPoints) VALUES 
        (1, 'Alex', 'Customer', 'alex@gmail.com', '09171234567', '$h_pass', '2024-01-01', 500)");
    
    // Default Address
    $db->exec("INSERT INTO CUSTOMER_ADDRESS (Addr_Cust_ID, Addr_Label, Addr_Street, Addr_Brgy, Addr_City, Addr_IsDflt) VALUES 
        (1, 'Home', 'Infinity Tower', 'Fort Bonifacio', 'Taguig', 'Y')");

    // Full Menu Items from database.sql
    $db->exec("INSERT INTO MENU_ITEM (Item_Name, Item_Categ, Item_Price, Item_Desc, Item_Image) VALUES 
        ('6-Pc Bucket', 'Buckets', 675.00, 'Original or Hot & Crispy with rice and drinks', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b4'),
        ('8-Pc Bucket', 'Buckets', 850.00, 'Delicious signature chicken for the group', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b5'),
        ('10-Pc Bucket', 'Buckets', 1050.00, 'KFCs finest chicken in 10-piece feast', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b6'),
        ('1-Pc Chicken Combo', 'Chicken Meals', 159.00, 'Signature chicken with rice and drink', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c0'),
        ('2-Pc Chicken Combo', 'Chicken Meals', 249.00, 'Double the chicken, double the taste', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c1'),
        ('Chicken Steak Meal', 'Chicken Meals', 145.00, 'Breaded chicken fillet with gravy and rice', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c2'),
        ('Zinger Burger', 'Burgers & Sandwiches', 159.00, 'The world-famous spicy burger', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d0'),
        ('Junior Zinger', 'Burgers & Sandwiches', 110.00, 'Mini spicy zinger for shorter cravings', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d1'),
        ('Crispy Burger', 'Burgers & Sandwiches', 70.00, 'Budget friendly classic chicken burger', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d2'),
        ('Famous Bowl', 'Snacks', 129.00, 'Mashed potato with chicken shots and corn', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e0'),
        ('Shawarma Twister', 'Snacks', 145.00, 'Classic twister with shawarma flavors', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e1'),
        ('Bucket of Fries', 'Snacks', 199.00, 'Shared bucket of signature KFC fries', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e2'),
        ('Iced Tea', 'Drinks', 65.00, 'Refreshingly brewed classic iced tea', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4f0'),
        ('Real Mango Fizz', 'Drinks', 85.00, 'Tropical mango with soda fizz and bits', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4f2'),
        ('Chocolate Sundae', 'Desserts', 45.00, 'Creamy vanilla soft serve with chocolate syrup', 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7800'),
        ('Brownie', 'Desserts', 35.00, 'Fudgy chocolate brownie square', 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7801'),
        ('Egg Tart', 'Desserts', 40.00, 'Signature flaky crust with creamy custard', 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7802')");
    
    // Sample Promotions
    $today = date('Y-m-d');
    $next_month = date('Y-m-d', strtotime('+1 month'));
    $db->exec("INSERT INTO PROMOTION (Promo_Code, Promo_DiscType, Promo_DiscVal, Promo_MinAmt, Promo_StartDate, Promo_EndDate) VALUES 
        ('KFC50', 'Fixed', 50, 500, '$today', '$next_month'),
        ('BUCKET10', 'Percentage', 10, 1000, '$today', '$next_month')");
}

// echo "Database initialized with SQLite!";
?>
