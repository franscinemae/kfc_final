-- KFC DELIVERY SYSTEM - FULL SCHEMA (MySQL 8.0 Optimized)
-- Updated based on user-provided schema

CREATE DATABASE IF NOT EXISTS kfc_delivery;
USE kfc_delivery;

-- 1. ROLE DEFINITION
CREATE TABLE IF NOT EXISTS ROLE (
    Role_ID INT AUTO_INCREMENT PRIMARY KEY,
    Role_Name VARCHAR(20) NOT NULL -- 'Admin', 'Manager', 'Kitchen', 'Rider'
);

-- 2. BRANCH TABLE
CREATE TABLE IF NOT EXISTS BRANCH (
    Brnch_ID INT AUTO_INCREMENT PRIMARY KEY,
    Brnch_Name VARCHAR(50) NOT NULL,
    Brnch_Address VARCHAR(100) NOT NULL,
    Brnch_City VARCHAR(50) NOT NULL,
    Brnch_PhonNum CHAR(11) NOT NULL,
    Brnch_OpStart TIME NOT NULL,
    Brnch_OpEnd TIME NOT NULL,
    Brnch_LNDelivery CHAR(1) DEFAULT 'N',
    Brnch_Status CHAR(1) DEFAULT 'Y',
    Brnch_Weather_Void TINYINT(1) DEFAULT 0
);

-- 3. CUSTOMER TABLE
CREATE TABLE IF NOT EXISTS CUSTOMER (
    Cust_ID INT AUTO_INCREMENT PRIMARY KEY,
    Cust_Fname VARCHAR(35) NOT NULL,
    Cust_Lname VARCHAR(35) NOT NULL,
    Cust_Email VARCHAR(100) UNIQUE NOT NULL,
    Cust_Phone VARCHAR(20) UNIQUE NOT NULL,
    Cust_PassHash VARCHAR(255) NOT NULL,
    Cust_RegisDate DATE NOT NULL,
    Cust_AccStatus VARCHAR(20) NOT NULL DEFAULT 'Active',
    Cust_LoyaltyPoints INT NOT NULL DEFAULT 0
);

-- 4. CUSTOMER ADDRESSES
CREATE TABLE IF NOT EXISTS CUSTOMER_ADDRESS (
    Addr_ID INT AUTO_INCREMENT PRIMARY KEY,
    Addr_Cust_ID INT NOT NULL,
    Addr_Label VARCHAR(30) NOT NULL,
    Addr_Street VARCHAR(100) NOT NULL,
    Addr_Brgy VARCHAR(50) NOT NULL,
    Addr_City VARCHAR(50) NOT NULL,
    Addr_Lndmrk VARCHAR(100),
    Addr_IsDflt CHAR(1) DEFAULT 'N',
    FOREIGN KEY (Addr_Cust_ID) REFERENCES CUSTOMER(Cust_ID) ON DELETE CASCADE
);

-- 5. STAFF TABLE
CREATE TABLE IF NOT EXISTS STAFF (
    Staff_ID INT AUTO_INCREMENT PRIMARY KEY,
    Staff_Brnch_ID INT NOT NULL,
    Staff_Role_ID INT NOT NULL,
    Staff_Fname VARCHAR(35) NOT NULL,
    Staff_Lname VARCHAR(35) NOT NULL,
    Staff_Email VARCHAR(100) NOT NULL UNIQUE,
    Staff_Phone VARCHAR(15) UNIQUE, 
    Staff_PassHash VARCHAR(255) NOT NULL,
    Staff_RegisDate DATE NOT NULL,
    Staff_AccStatus VARCHAR(20) NOT NULL DEFAULT 'Active',
    Staff_Status VARCHAR(20) NOT NULL DEFAULT 'Active',
    FOREIGN KEY (Staff_Brnch_ID) REFERENCES BRANCH(Brnch_ID),
    FOREIGN KEY (Staff_Role_ID) REFERENCES ROLE(Role_ID)
);

-- 6. MENU ITEMS
CREATE TABLE IF NOT EXISTS MENU_ITEM (
    Item_ID INT AUTO_INCREMENT PRIMARY KEY,
    Item_Name VARCHAR(50) NOT NULL,
    Item_Categ VARCHAR(30) NOT NULL,
    Item_Desc VARCHAR(200),
    Item_Price DECIMAL(7,2) NOT NULL,
    Item_IsAvail CHAR(1) DEFAULT 'Y',
    Item_Image VARCHAR(255)
);

-- 7. PROMOTIONS
CREATE TABLE IF NOT EXISTS PROMOTION (
    Promo_ID INT AUTO_INCREMENT PRIMARY KEY,
    Promo_Code VARCHAR(20) UNIQUE NOT NULL,
    Promo_DiscType VARCHAR(20) NOT NULL,
    Promo_DiscVal DECIMAL(5,2) NOT NULL,
    Promo_MinAmt DECIMAL(7,2) NOT NULL,
    Promo_StartDate DATE NOT NULL,
    Promo_EndDate DATE NOT NULL
);

-- 8. ORDER TABLE
CREATE TABLE IF NOT EXISTS `ORDER` (
    Order_ID INT AUTO_INCREMENT PRIMARY KEY,
    Order_Cust_ID INT NOT NULL,
    Order_Brnch_ID INT NOT NULL,
    Order_Addr_ID INT NOT NULL,
    Order_Staff_ID INT,
    Order_Rider_Name VARCHAR(20), 
    Order_Num VARCHAR(20) UNIQUE NOT NULL,
    Order_DateTime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Order_Status VARCHAR(20) NOT NULL DEFAULT 'Received',
    Order_Subtotal DECIMAL(8,2) NOT NULL,
    Order_DelFee DECIMAL(6,2) DEFAULT 49.00,
    Order_DiscAmt DECIMAL(7,2) DEFAULT 0.00,
    Order_TotalAmt DECIMAL(8,2) CHECK (Order_TotalAmt <= 2000.00), -- Rule: Max 2k
    Order_PromoCode VARCHAR(20),
    Order_Instruction VARCHAR(300),
    Order_IsExtrWthr CHAR(1) CHECK (Order_IsExtrWthr IN ('Y', 'N')),
    Order_Payment_Method VARCHAR(20) DEFAULT 'COD',
    Order_Payment_Status VARCHAR(20) DEFAULT 'Unpaid',
    FOREIGN KEY (Order_Cust_ID) REFERENCES CUSTOMER(Cust_ID),
    FOREIGN KEY (Order_Brnch_ID) REFERENCES BRANCH(Brnch_ID),
    FOREIGN KEY (Order_Addr_ID) REFERENCES CUSTOMER_ADDRESS(Addr_ID),
    FOREIGN KEY (Order_Staff_ID) REFERENCES STAFF(Staff_ID)
);

-- 9. ORDER ITEMS
CREATE TABLE IF NOT EXISTS ORDER_ITEM (
    OItem_ID INT AUTO_INCREMENT PRIMARY KEY,
    OItem_Order_ID INT NOT NULL,
    OItem_Item_ID INT NOT NULL,
    OItem_Qty SMALLINT NOT NULL,
    OItem_UnitPrice DECIMAL(7,2) NOT NULL,
    OItem_Subtotal DECIMAL(8,2) NOT NULL,
    OItem_Options JSON,
    OItem_Instructions VARCHAR(300),
    FOREIGN KEY (OItem_Order_ID) REFERENCES `ORDER`(Order_ID),
    FOREIGN KEY (OItem_Item_ID) REFERENCES MENU_ITEM(Item_ID)
);

-- 10. DELIVERY TRACKING
CREATE TABLE IF NOT EXISTS DELIVERY (
    Dlvry_ID INT AUTO_INCREMENT PRIMARY KEY,
    Dlvry_Order_ID INT NOT NULL,
    Dlvry_Staff_ID INT NOT NULL,
    Dlvry_PickupTm DATETIME,
    Dlvry_CompleteTm DATETIME,
    Dlvry_Status VARCHAR(20) NOT NULL,
    Dlvry_IssueRrpt CHAR(1) DEFAULT 'N',
    Dlvry_IssueDesc VARCHAR(300),
    Dlvry_EstTime VARCHAR(50),
    FOREIGN KEY (Dlvry_Order_ID) REFERENCES `ORDER`(Order_ID),
    FOREIGN KEY (Dlvry_Staff_ID) REFERENCES STAFF(Staff_ID)
);

-- 11. PAYMENT
CREATE TABLE IF NOT EXISTS PAYMENT (
    Pay_ID INT AUTO_INCREMENT PRIMARY KEY,
    Pay_Order_ID INT NOT NULL,
    Pay_Method ENUM('Cash','GCash','Credit Card','Debit Card') NOT NULL,
    Pay_Amount DECIMAL(10,2) NOT NULL,
    Pay_TransacID VARCHAR(100),
    Pay_DateTime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Pay_RefundAmt DECIMAL(10,2) DEFAULT 0.00,
    Pay_Status VARCHAR(20),
    FOREIGN KEY (Pay_Order_ID) REFERENCES `ORDER`(Order_ID)
);

-- 12. FEEDBACK
CREATE TABLE IF NOT EXISTS FEEDBACK (
    Fdbk_ID INT AUTO_INCREMENT PRIMARY KEY,
    Fdbk_Order_ID INT NOT NULL,
    Fdbk_Cust_ID INT NOT NULL,
    Fdbk_Staff_ID INT,
    Fdbk_Type VARCHAR(30) NOT NULL,
    Fdbk_Rating SMALLINT CHECK (Fdbk_Rating BETWEEN 1 AND 5),
    Fdbk_Desc VARCHAR(500),
    Fdbk_DateTime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Fdbk_Status VARCHAR(20) NOT NULL,
    Fdbk_Notes VARCHAR(300),
    FOREIGN KEY (Fdbk_Order_ID) REFERENCES `ORDER`(Order_ID),
    FOREIGN KEY (Fdbk_Cust_ID) REFERENCES CUSTOMER(Cust_ID),
    FOREIGN KEY (Fdbk_Staff_ID) REFERENCES STAFF(Staff_ID)
);

-- 13. STATUS LOG
CREATE TABLE IF NOT EXISTS ORDER_STATUS_LOG (
    Log_ID INT AUTO_INCREMENT PRIMARY KEY,
    Log_Order_ID INT NOT NULL,
    Log_Status VARCHAR(20) NOT NULL,
    Log_DateTime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Log_Order_ID) REFERENCES `ORDER`(Order_ID)
);

-- =========================================================
-- SEED DATA
-- =========================================================

-- Roles
INSERT INTO ROLE (Role_Name) VALUES ('Admin'), ('Branch Manager'), ('Staff'), ('Branch Rider');
-- To prevent duplicates if script is run multiple times, you might want UNIQUE on Role_Name
-- ALTER TABLE ROLE ADD UNIQUE (Role_Name); 

-- Branch
INSERT INTO BRANCH (Brnch_Name, Brnch_Address, Brnch_City, Brnch_PhonNum, Brnch_OpStart, Brnch_OpEnd, Brnch_LNDelivery) 
VALUES 
('BGC High Street', '7th Ave, BGC', 'Taguig', '09171234567', '09:00:00', '23:00:00', 'Y'),
('Makati Ave', 'Ayala Center, Makati', 'Makati', '09177654321', '10:00:00', '21:00:00', 'Y');

-- Staff
INSERT INTO STAFF (Staff_ID, Staff_Brnch_ID, Staff_Role_ID, Staff_Fname, Staff_Lname, Staff_Email, Staff_Phone, Staff_PassHash, Staff_RegisDate)
VALUES 
(1, 1, 1, 'Admin', 'KFC', 'admin@kfc.ph', '09991111111', 'password123', '2024-01-01'),
(2, 1, 2, 'Juan', 'Dela Cruz', 'manager@kfc.ph', '09992222222', 'password123', '2024-01-01'),
(4, 1, 4, 'Ricardo', 'Rider', 'rider@kfc.ph', '09994444444', 'password123', '2024-01-01'),
(5, 1, 3, 'brody', 'patual', 'brody@gmail.com', '09279549400', 'password123', '2026-05-09'),
(6, 2, 2, 'kristine', 'namocatcat', 'kristine@gmail.com', '09153341655', 'password123', '2026-05-11'),
(7, 2, 4, 'francis', 'ramirez', 'fran.cisemacon@gmail.com', '09279549401', 'password123', '2026-05-11'),
(8, 2, 3, 'camela', 'patual', 'camela@gmail.com', '09123456789', 'password123', '2026-05-11');

-- Customer
INSERT INTO CUSTOMER (Cust_Fname, Cust_Lname, Cust_Email, Cust_Phone, Cust_PassHash, Cust_RegisDate, Cust_LoyaltyPoints)
VALUES ('Alex', 'Customer', 'alex@gmail.com', '09171234567', 'password123', '2024-01-01', 500);

-- Customer Address
INSERT INTO CUSTOMER_ADDRESS (Addr_Cust_ID, Addr_Label, Addr_Street, Addr_Brgy, Addr_City, Addr_IsDflt)
VALUES (1, 'Home', 'Infinity Tower', 'Fort Bonifacio', 'Taguig', 'Y');

-- Menu Items
INSERT INTO MENU_ITEM (Item_Name, Item_Categ, Item_Price, Item_Desc, Item_Image) VALUES 
-- Buckets
('6-Pc Bucket', 'Buckets', 675.00, 'Original or Hot & Crispy with rice and drinks', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b4'),
('8-Pc Bucket', 'Buckets', 850.00, 'Delicious signature chicken for the group', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b5'),
('10-Pc Bucket', 'Buckets', 1050.00, 'KFCs finest chicken in 10-piece feast', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4b6'),

-- Chicken Meals
('1-Pc Chicken Combo', 'Chicken Meals', 159.00, 'Signature chicken with rice and drink', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c0'),
('2-Pc Chicken Combo', 'Chicken Meals', 249.00, 'Double the chicken, double the taste', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c1'),
('Chicken Steak Meal', 'Chicken Meals', 145.00, 'Breaded chicken fillet with gravy and rice', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4c2'),

-- Burgers
('Zinger Burger', 'Burgers & Sandwiches', 159.00, 'The world-famous spicy burger', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d0'),
('Junior Zinger', 'Burgers & Sandwiches', 110.00, 'Mini spicy zinger for shorter cravings', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d1'),
('Crispy Burger', 'Burgers & Sandwiches', 70.00, 'Budget friendly classic chicken burger', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4d2'),

-- Snacks
('Famous Bowl', 'Snacks', 129.00, 'Mashed potato with chicken shots and corn', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e0'),
('Shawarma Twister', 'Snacks', 145.00, 'Classic twister with shawarma flavors', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e1'),
('Bucket of Fries', 'Snacks', 199.00, 'Shared bucket of signature KFC fries', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4e2'),

-- Drinks
('Iced Tea', 'Drinks', 65.00, 'Refreshingly brewed classic iced tea', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4f0'),
('Real Mango Fizz', 'Drinks', 85.00, 'Tropical mango with soda fizz and bits', 'https://kfc-ph-api.tictuk.com/image/628f2f6e72c842b08007d4f2'),

-- Desserts
('Chocolate Sundae', 'Desserts', 45.00, 'Creamy vanilla soft serve with chocolate syrup', 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7800'),
('Brownie', 'Desserts', 35.00, 'Fudgy chocolate brownie square', 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7801'),
('Egg Tart', 'Desserts', 40.00, 'Signature flaky crust with creamy custard', 'https://kfc-ph-api.tictuk.com/image/62b41984714e820158bc7802');
