<?php
// init_mysql.php - Automatically creates tables in MySQL if they don't exist
// Useful for users who haven't imported database.sql yet

function initMySQLSchema($conn) {
    $queries = [
        "CREATE TABLE IF NOT EXISTS ROLE (
            Role_ID INT AUTO_INCREMENT PRIMARY KEY,
            Role_Name VARCHAR(50) NOT NULL UNIQUE
        )",
        "CREATE TABLE IF NOT EXISTS BRANCH (
            Brnch_ID INT AUTO_INCREMENT PRIMARY KEY,
            Brnch_Name VARCHAR(100) NOT NULL,
            Brnch_Location TEXT,
            Brnch_Contact VARCHAR(20)
        )",
        "CREATE TABLE IF NOT EXISTS STAFF (
            Staff_ID INT AUTO_INCREMENT PRIMARY KEY,
            Staff_Brnch_ID INT,
            Staff_Role_ID INT,
            Staff_Fname VARCHAR(50),
            Staff_Lname VARCHAR(50),
            Staff_Email VARCHAR(100) UNIQUE,
            Staff_Phone VARCHAR(20),
            Staff_PassHash VARCHAR(255),
            Staff_RegisDate DATE,
            Staff_AccStatus VARCHAR(20) DEFAULT 'Active',
            Staff_Status VARCHAR(20) DEFAULT 'Active',
            FOREIGN KEY (Staff_Brnch_ID) REFERENCES BRANCH(Brnch_ID),
            FOREIGN KEY (Staff_Role_ID) REFERENCES ROLE(Role_ID)
        )",
        "CREATE TABLE IF NOT EXISTS CUSTOMER (
            Cust_ID INT AUTO_INCREMENT PRIMARY KEY,
            Cust_Fname VARCHAR(50),
            Cust_Lname VARCHAR(50),
            Cust_Email VARCHAR(100) UNIQUE,
            Cust_Phone VARCHAR(20),
            Cust_PassHash VARCHAR(255),
            Cust_RegisDate DATE,
            Cust_AccStatus VARCHAR(20) DEFAULT 'Active',
            Cust_LoyaltyPoints INT DEFAULT 0
        )",
        "CREATE TABLE IF NOT EXISTS CUSTOMER_ADDRESS (
            Addr_ID INT AUTO_INCREMENT PRIMARY KEY,
            Addr_Cust_ID INT,
            Addr_Label VARCHAR(50),
            Addr_Street TEXT,
            Addr_City VARCHAR(100),
            Addr_Notes TEXT,
            Addr_IsDefault CHAR(1) DEFAULT 'N',
            FOREIGN KEY (Addr_Cust_ID) REFERENCES CUSTOMER(Cust_ID)
        )",
        "CREATE TABLE IF NOT EXISTS MENU_ITEM (
            Item_ID INT AUTO_INCREMENT PRIMARY KEY,
            Item_Name VARCHAR(100),
            Item_Desc TEXT,
            Item_Price DECIMAL(10,2),
            Item_Category VARCHAR(50),
            Item_Image VARCHAR(255),
            Item_IsAvailable CHAR(1) DEFAULT 'Y'
        )",
        "CREATE TABLE IF NOT EXISTS `ORDER` (
            Order_ID INT AUTO_INCREMENT PRIMARY KEY,
            Order_Cust_ID INT,
            Order_Addr_ID INT,
            Order_Brnch_ID INT,
            Order_Date DATETIME DEFAULT CURRENT_TIMESTAMP,
            Order_Total DECIMAL(10,2),
            Order_Type VARCHAR(20),
            Order_Status VARCHAR(50) DEFAULT 'Received',
            FOREIGN KEY (Order_Cust_ID) REFERENCES CUSTOMER(Cust_ID),
            FOREIGN KEY (Order_Addr_ID) REFERENCES CUSTOMER_ADDRESS(Addr_ID),
            FOREIGN KEY (Order_Brnch_ID) REFERENCES BRANCH(Brnch_ID)
        )",
        "CREATE TABLE IF NOT EXISTS ORDER_ITEM (
            OI_ID INT AUTO_INCREMENT PRIMARY KEY,
            OI_Order_ID INT,
            OI_Item_ID INT,
            OI_Qty INT,
            OI_Price DECIMAL(10,2),
            FOREIGN KEY (OI_Order_ID) REFERENCES `ORDER`(Order_ID),
            FOREIGN KEY (OI_Item_ID) REFERENCES MENU_ITEM(Item_ID)
        )",
        "CREATE TABLE IF NOT EXISTS ORDER_STATUS_LOG (
            Log_ID INT AUTO_INCREMENT PRIMARY KEY,
            Log_Order_ID INT,
            Log_Status VARCHAR(50),
            Log_Time DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (Log_Order_ID) REFERENCES `ORDER`(Order_ID)
        )"
    ];

    foreach ($queries as $q) {
        $conn->query($q);
    }

    // Seed Data
    $check = $conn->query("SELECT COUNT(*) as count FROM ROLE");
    $row = $check->fetch_assoc();
    if ($row['count'] == 0) {
        $conn->query("INSERT INTO ROLE (Role_Name) VALUES ('Admin'), ('Manager'), ('Kitchen Staff'), ('Rider')");
        $conn->query("INSERT INTO BRANCH (Brnch_Name, Brnch_Location, Brnch_Contact) VALUES ('KFC Main', 'Manila', '02-888-7-888')");
        
        // Default Admin (password123)
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO STAFF (Staff_Brnch_ID, Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_Phone, Staff_PassHash, Staff_RegisDate) 
                     VALUES (1, 1, 'Admin', 'User', 'admin@kfc.com', '09000000000', '$hash', CURDATE())");
                     
        // Default Customer (password123)
        $conn->query("INSERT INTO CUSTOMER (Cust_Fname, Cust_Lname, Cust_Email, Cust_Phone, Cust_PassHash, Cust_RegisDate)
                     VALUES ('Alex', 'Customer', 'alex@gmail.com', '09171234567', '$hash', '2024-01-01')");
    }
}
