# FuelStation - PHP Authentication & Admin Demo

This faculty-demo branch runs on PHP + MySQL under XAMPP. Flask/Python is not required. Existing CSS and browser JavaScript are retained; PHP handles routing, sessions, authentication, and database access.

## Included
- Customer signup, login, and logout
- Admin login, protected dashboard, and logout
- Customer, fuel-price, tank-stock, and staff management
- Existing page styling retained

## Setup
1. Copy the contents of this branch directly into C:/xampp/htdocs/ (so index.php is directly inside htdocs).
2. Start Apache and MySQL in XAMPP.
3. Import schema.sql in phpMyAdmin, then import seed.sql into the fuelstation database.
4. If your MySQL root account has a password, set MYSQL_PASSWORD in the PHP/Apache environment or update config.php.
5. Open http://localhost/ and http://localhost/admin/login.

Requires PHP 8.1+ with PDO and PDO MySQL enabled. Enable Apache mod_rewrite and AllowOverride All for clean URLs.

## Create an admin account
Run from C:/xampp/htdocs, replacing the sample password. This creates the admin if missing or resets its password if it already exists:
php -r "require 'config.php'; execq('INSERT INTO admins (username,password_hash,name) VALUES (?,?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), name=VALUES(name)', ['admin', password_hash('ChangeMe123!', PASSWORD_DEFAULT), 'Station Manager']);"

Existing admin passwords created by the old Flask/Werkzeug version must be reset once with the PHP command above because Werkzeug hashes are not PHP password_hash hashes. New customer accounts created through this PHP version use PHP password hashes. For a clean faculty demo, use a fresh import of schema.sql and seed.sql.\n\nURLs: /, /admin/login, /admin, /admin/logout.
The main branch is unchanged. This branch contains no Flask app, Python dependencies, Python launcher, or SQLite runtime database.
