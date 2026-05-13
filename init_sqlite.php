<?php
// init_sqlite.php - RUN ONCE TO SETUP PREVIEW DB
$db = new PDO('sqlite:kfc_delivery.sqlite');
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

// Seed basic data if empty
$count = $db->query("SELECT COUNT(*) FROM ROLE")->fetchColumn();
if ($count == 0) {
    $db->exec("INSERT INTO ROLE (Role_ID, Role_Name) VALUES (1, 'Admin'), (2, 'Branch Manager'), (3, 'Staff'), (4, 'Branch Rider')");
    $db->exec("INSERT INTO BRANCH (Brnch_ID, Brnch_Name, Brnch_City, Brnch_Status) VALUES (1, 'BGC High Street', 'Taguig', 'Y'), (2, 'Makati Ave', 'Makati', 'Y')");
    
    // Users from the provided screenshot
    $h_pass = password_hash('password123', PASSWORD_DEFAULT);
    $db->exec("INSERT INTO STAFF (Staff_ID, Staff_Brnch_ID, Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_PassHash, Staff_Status) VALUES 
        (1, 1, 1, 'Admin', 'KFC', 'admin@kfc.ph', '$h_pass', 'Active'),
        (2, 1, 2, 'Juan', 'Dela Cruz', 'manager@kfc.ph', '$h_pass', 'Active'),
        (4, 1, 4, 'Ricardo', 'Rider', 'rider@kfc.ph', '$h_pass', 'Active'),
        (5, 1, 3, 'brody', 'patual', 'brody@gmail.com', '$h_pass', 'Active'),
        (6, 2, 2, 'kristine', 'namocatcat', 'kristine@gmail.com', '$h_pass', 'Active'),
        (7, 2, 4, 'francis', 'ramirez', 'fran.cisemacon@gmail.com', '$h_pass', 'Active'),
        (8, 2, 3, 'camela', 'patual', 'camela@gmail.com', '$h_pass', 'Active')
    ");
    $db->exec("INSERT INTO MENU_ITEM (Item_Name, Item_Categ, Item_Price, Item_Image) VALUES 
        ('6pc Bucket Meal', 'Buckets', 499, '🍗'), 
        ('12pc Bucket Pack', 'Buckets', 899, '🍗'),
        ('Zinger Burger', 'Burgers & Sandwiches', 120, '🍔'), 
        ('Famous Bowl', 'Snacks', 85, '🥣'),
        ('Krushers Chocolate', 'Desserts', 110, '🥤'),
        ('Chocolate Sundae', 'Desserts', 45, '🍦'),
        ('Egg Tart', 'Desserts', 40, '🥧')
    ");
}

// echo "Database initialized with SQLite!";
?>
