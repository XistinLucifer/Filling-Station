# FuelStation - PHP Authentication & Admin Demo

This faculty-demo branch runs on PHP + MySQL under XAMPP. Flask/Python is not required. Existing CSS and browser JavaScript are retained; PHP handles routing, sessions, authentication, and database access.

## Included
- Customer signup, login, and logout
- Admin login, protected dashboard, and logout
- Customer, fuel-price, tank-stock, and staff management
- Existing page styling retained

## Setup
1. Place this branch in the XAMPP htdocs folder, e.g. C:/xampp/htdocs/Filling-Station.
2. Start Apache and MySQL in XAMPP.
3. Import schema.sql using phpMyAdmin.
4. If your MySQL root account has a password, set MYSQL_PASSWORD in the PHP/Apache environment or update config.php.
5. Open http://localhost/ and http://localhost/admin/login.

Requires PHP 8.0+ and PDO MySQL. Enable Apache mod_rewrite and AllowOverride All for clean URLs.

## Create an admin account
Run from the project folder, replacing the sample password:
php -r "require 'config.php'; execq('INSERT INTO admins (username,password_hash,name) VALUES (?,?,?)', ['admin', password_hash('ChangeMe123!', PASSWORD_DEFAULT), 'Station Manager']);"

URLs: /, /admin/login, /admin, /admin/logout.
The main branch is unchanged. This branch no longer uses Flask, Python packages, or a Python server.
