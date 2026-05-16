# KFC PHP Delivery Platform - XAMPP Setup Instructions

This project is built using **PHP 8.x** and **MySQL 8.0**. It is designed to run locally using XAMPP.

## 1. Prerequisites
- Install [XAMPP](https://www.apachefriends.org/index.html).
- Ensure Apache and MySQL are running in the XAMPP Control Panel.

## 2. Directory Setup
1. Move the project folder to `C:\xampp\htdocs\kfc-ph-delivery-platform`.
2. Access the site via `http://localhost/kfc-ph-delivery-platform`.

## 3. Database Configuration
1. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
2. Create a new database named `kfc_delivery`.
3. Select the `kfc_delivery` database and click the **Import** tab.
4. Choose the `database.sql` file from the project directory and click **Go**.

## 4. Why don't I see same data as the Online Preview?
The data you create in the **Online Preview** is stored in a temporary cloud file (`.sqlite`). 
When you run it on **XAMPP**, the website starts using your **Local MySQL Database**.

- **To sync accounts:** You must manually create them on your local machine or export/import the SQL.
- **Always Import:** Make sure you have imported `database.sql` to your local phpMyAdmin to have the initial staff and menu items.

## 5. Adding Your Local Pictures
To use your own images (like the chicken buckets):
1. Create a folder named `pics` inside your project root folder.
2. Put your `.jpg` or `.png` files inside that `pics` folder.
3. Open `assets.php` and update the file paths. 
   - Example: `'6-Pc Bucket' => 'pics/6pcs bucket.jpg'`
4. These images will now appear on your website when run locally.

## 6. Troubleshooting Connection
If you get a "Database Connection Error":
- Open `db_connect.php`.
- Check if your MySQL has a password (default XAMPP is empty `""`).
- If you have a password, update `$password = "your_password";` on line 13.
- Check your MySQL port in the XAMPP Control Panel. If it is not `3306`, update line 15.

## 5. Demo Credentials
| Role | Email | Password |
|------|-------|----------|
| Admin | admin@kfc.ph | password123 |
| Manager | manager@kfc.ph | password123 |
| Customer | alex@gmail.com | password123 |
| Rider | rider@kfc.ph | password123 |

---
**Note:** All images are using emojis as placeholders. You can replace them with real URL links in the `MENU_ITEM` table.
