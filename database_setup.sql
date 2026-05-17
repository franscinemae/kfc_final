-- COMPLETE DATABASE SETUP SQL for KFC Delivery System
-- Copy and paste this into phpMyAdmin's 'SQL' tab

CREATE DATABASE IF NOT EXISTS kfc_delivery;
USE kfc_delivery;

-- 1. ROLE TABLE
CREATE TABLE IF NOT EXISTS ROLE (
    Role_ID INT AUTO_INCREMENT PRIMARY KEY,
    Role_Name VARCHAR(50) NOT NULL UNIQUE
);

INSERT IGNORE INTO ROLE (Role_ID, Role_Name) VALUES 
(1, 'Admin'), (2, 'Branch Manager'), (3, 'Kitchen Staff'), (4, 'Rider');

-- 2. BRANCH TABLE
CREATE TABLE IF NOT EXISTS BRANCH (
    Brnch_ID INT AUTO_INCREMENT PRIMARY KEY,
    Brnch_Name VARCHAR(100) NOT NULL,
    Brnch_Address TEXT,
    Brnch_Status CHAR(1) DEFAULT 'Y',
    Brnch_Weather_Void TINYINT(1) DEFAULT 0
);

INSERT IGNORE INTO BRANCH (Brnch_ID, Brnch_Name, Brnch_Address) VALUES 
(1, 'KFC CEBU IT PARK', 'Apas, Cebu City, 6000 Cebu'),
(2, 'KFC SM CITY CEBU', 'North Reclamation Area, Cebu City');

-- 3. STAFF TABLE
CREATE TABLE IF NOT EXISTS STAFF (
    Staff_ID INT AUTO_INCREMENT PRIMARY KEY,
    Staff_Role_ID INT,
    Staff_Brnch_ID INT,
    Staff_Fname VARCHAR(50) NOT NULL,
    Staff_Lname VARCHAR(50) NOT NULL,
    Staff_Email VARCHAR(100) NOT NULL UNIQUE,
    Staff_PassHash VARCHAR(255) NOT NULL,
    Staff_Phone VARCHAR(20),
    Staff_Status VARCHAR(20) DEFAULT 'Active',
    FOREIGN KEY (Staff_Role_ID) REFERENCES ROLE(Role_ID),
    FOREIGN KEY (Staff_Brnch_ID) REFERENCES BRANCH(Brnch_ID)
);

-- Default Admin: admin@kfc.com / admin123
INSERT IGNORE INTO STAFF (Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_PassHash, Staff_Status) 
VALUES (1, 'System', 'Admin', 'admin@kfc.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Active');

-- 4. CUSTOMER TABLE
CREATE TABLE IF NOT EXISTS CUSTOMER (
    Cust_ID INT AUTO_INCREMENT PRIMARY KEY,
    Cust_Fname VARCHAR(50) NOT NULL,
    Cust_Lname VARCHAR(50) NOT NULL,
    Cust_Email VARCHAR(100) NOT NULL UNIQUE,
    Cust_Phone VARCHAR(20) NOT NULL,
    Cust_PassHash VARCHAR(255) NOT NULL,
    Cust_RegisDate DATE NOT NULL
);

-- 5. CUSTOMER_ADDRESS TABLE
CREATE TABLE IF NOT EXISTS CUSTOMER_ADDRESS (
    Addr_ID INT AUTO_INCREMENT PRIMARY KEY,
    Addr_Cust_ID INT,
    Addr_Label VARCHAR(50) DEFAULT 'Home',
    Addr_Street TEXT NOT NULL,
    Addr_Brgy VARCHAR(100),
    Addr_City VARCHAR(100),
    Addr_IsDflt CHAR(1) DEFAULT 'N',
    FOREIGN KEY (Addr_Cust_ID) REFERENCES CUSTOMER(Cust_ID) ON DELETE CASCADE
);

-- 6. MENU_ITEM TABLE
CREATE TABLE IF NOT EXISTS MENU_ITEM (
    Item_ID INT AUTO_INCREMENT PRIMARY KEY,
    Item_Name VARCHAR(100) NOT NULL,
    Item_Desc TEXT,
    Item_Price DECIMAL(10, 2) NOT NULL,
    Item_Categ VARCHAR(50),
    Item_Image VARCHAR(255),
    Item_IsAvail CHAR(1) DEFAULT 'Y'
);

INSERT IGNORE INTO MENU_ITEM (Item_Name, Item_Desc, Item_Price, Item_Categ, Item_Image) VALUES
('1-pc Chicken Meal', 'Original Recipe or Hot & Crispy with rice and gravy', 115.00, 'Chicken', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c1'),
('Zinger Burger', 'Spicy signature chicken burger', 135.00, 'Burgers', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d0'),
('Fully Loaded Meal', '1-pc chicken with spaghetti, rice, gravy and coke', 199.00, 'Combos', 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7800'),
('Spaghetti w/ Meatballs', 'KFC signature sweet style spaghetti', 75.00, 'Pasta', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e0');

-- 7. PROMOTION TABLE
CREATE TABLE IF NOT EXISTS PROMOTION (
    Promo_ID INT AUTO_INCREMENT PRIMARY KEY,
    Promo_Code VARCHAR(20) NOT NULL UNIQUE,
    Promo_DiscType VARCHAR(20), -- 'Percentage' or 'Fixed'
    Promo_DiscVal DECIMAL(10,2),
    Promo_MinAmt DECIMAL(10,2) DEFAULT 0,
    Promo_EndDate DATE
);

INSERT IGNORE INTO PROMOTION (Promo_Code, Promo_DiscType, Promo_DiscVal, Promo_MinAmt, Promo_EndDate) 
VALUES ('KFC50', 'Fixed', 50.00, 500.00, '2026-12-31');

-- 8. ORDER TABLE (ORDER is a keyword, backticks needed in queries)
CREATE TABLE IF NOT EXISTS `ORDER` (
    Order_ID INT AUTO_INCREMENT PRIMARY KEY,
    Order_Cust_ID INT,
    Order_Brnch_ID INT,
    Order_Addr_ID INT,
    Order_Num VARCHAR(20) NOT NULL,
    Order_Subtotal DECIMAL(10, 2) NOT NULL,
    Order_TotalAmt DECIMAL(10, 2) NOT NULL,
    Order_DiscAmt DECIMAL(10, 2) DEFAULT 0,
    Order_PromoCode VARCHAR(20),
    Order_Status VARCHAR(50) DEFAULT 'Received',
    Order_IsExtrWthr CHAR(1) DEFAULT 'N',
    Order_Payment_Method VARCHAR(50),
    Order_Payment_Status VARCHAR(50),
    Order_DateTime DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Order_Cust_ID) REFERENCES CUSTOMER(Cust_ID),
    FOREIGN KEY (Order_Brnch_ID) REFERENCES BRANCH(Brnch_ID)
);

-- 9. ORDER_ITEM TABLE
CREATE TABLE IF NOT EXISTS ORDER_ITEM (
    OItem_ID INT AUTO_INCREMENT PRIMARY KEY,
    OItem_Order_ID INT,
    OItem_Item_ID INT,
    OItem_Qty INT NOT NULL,
    OItem_UnitPrice DECIMAL(10, 2) NOT NULL,
    OItem_Subtotal DECIMAL(10, 2) NOT NULL,
    OItem_Options TEXT,
    OItem_Instructions TEXT,
    FOREIGN KEY (OItem_Order_ID) REFERENCES `ORDER`(Order_ID) ON DELETE CASCADE,
    FOREIGN KEY (OItem_Item_ID) REFERENCES MENU_ITEM(Item_ID)
);

-- 10. DELIVERY TABLE
CREATE TABLE IF NOT EXISTS DELIVERY (
    Dlvry_ID INT AUTO_INCREMENT PRIMARY KEY,
    Dlvry_Order_ID INT,
    Dlvry_Staff_ID INT, -- The Rider
    Dlvry_Status VARCHAR(50) DEFAULT 'Pending',
    Dlvry_Start_Time DATETIME,
    Dlvry_End_Time DATETIME,
    Dlvry_IssueRrpt CHAR(1) DEFAULT 'N',
    FOREIGN KEY (Dlvry_Order_ID) REFERENCES `ORDER`(Order_ID),
    FOREIGN KEY (Dlvry_Staff_ID) REFERENCES STAFF(Staff_ID)
);

-- 11. FEEDBACK TABLE
CREATE TABLE IF NOT EXISTS FEEDBACK (
    Fdbk_ID INT AUTO_INCREMENT PRIMARY KEY,
    Fdbk_Order_ID INT,
    Fdbk_Rating INT, -- 1 to 5
    Fdbk_Comment TEXT,
    Fdbk_Date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Fdbk_Order_ID) REFERENCES `ORDER`(Order_ID)
);

-- 12. ORDER_STATUS_LOG TABLE
CREATE TABLE IF NOT EXISTS ORDER_STATUS_LOG (
    Log_ID INT AUTO_INCREMENT PRIMARY KEY,
    Log_Order_ID INT,
    Log_Status VARCHAR(50),
    Log_Timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Log_Order_ID) REFERENCES `ORDER`(Order_ID) ON DELETE CASCADE
);

-- 13. PAYMENT TABLE
CREATE TABLE IF NOT EXISTS PAYMENT (
    Pay_ID INT AUTO_INCREMENT PRIMARY KEY,
    Pay_Order_ID INT,
    Pay_Method VARCHAR(50),
    Pay_Amount DECIMAL(10,2),
    Pay_Status VARCHAR(50),
    Pay_Date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Pay_Order_ID) REFERENCES `ORDER`(Order_ID) ON DELETE CASCADE
);
