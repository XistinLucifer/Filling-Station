<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/includes/app.php';

$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if (str_starts_with($path, '/api/') || str_starts_with($path, '/admin/api/')) {
        api_route($path, $method);
        exit;
    }

    if ($path === '/admin/login' && $method === 'POST') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $admin = fetch_one('SELECT * FROM admins WHERE username = ?', [$username]);

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['admin_id'];
            $_SESSION['admin_name'] = $admin['name'] ?: $admin['username'];
            header('Location: /admin');
            exit;
        }

        $_SESSION['admin_error'] = 'Invalid username or password.';
        header('Location: /admin/login');
        exit;
    }

    if ($path === '/admin/logout') {
        unset($_SESSION['admin_id'], $_SESSION['admin_name']);
        session_regenerate_id(true);
        header('Location: /admin/login');
        exit;
    }

    if ($path === '/admin/login') {
        if (!empty($_SESSION['admin_id'])) {
            header('Location: /admin');
            exit;
        }
        require __DIR__ . '/pages/admin-login.php';
        exit;
    }

    if ($path === '/admin') {
        if (empty($_SESSION['admin_id'])) {
            header('Location: /admin/login');
            exit;
        }
        require __DIR__ . '/pages/admin-dashboard.php';
        exit;
    }

    if ($path === '/') {
        $settings = [];
        foreach (fetch_all('SELECT setting_key, setting_value FROM site_settings') as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        $fuel_prices = fetch_all(
            'SELECT name AS fuel_name, price, unit FROM fuel_type WHERE is_active = 1 ORDER BY display_order'
        );
        $services = fetch_all('SELECT * FROM services WHERE is_active = 1 ORDER BY display_order');
        $testimonials = fetch_all('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY created_at DESC');
        $year = date('Y');
        require __DIR__ . '/pages/home.php';
        exit;
    }

    http_response_code(404);
    echo 'Page not found.';
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    echo 'Application error. Check the PHP error log and database connection.';
}
