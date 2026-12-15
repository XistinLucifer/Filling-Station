<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function app_base_path(): string
{
    $directory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return $directory === '/' || $directory === '.' ? '' : rtrim($directory, '/');
}

function app_url(string $path = ''): string
{
    return app_base_path() . '/' . ltrim($path, '/');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fetch_all(string $sql, array $parameters = []): array
{
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    return $statement->fetchAll();
}

function fetch_one(string $sql, array $parameters = []): ?array
{
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    $row = $statement->fetch();
    return $row === false ? null : $row;
}

function execute_sql(string $sql, array $parameters = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function json_response(mixed $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_data(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($contentType, 'application/json')) {
        $decoded = json_decode(file_get_contents('php://input') ?: '', true);
        return is_array($decoded) ? $decoded : [];
    }

    return $_POST;
}

function required_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        json_response(['error' => 'unauthorized'], 401);
    }
}

function api_route(string $path, string $method): void
{
    if (str_starts_with($path, '/admin/api/')) {
        required_admin();
    }

    if ($path === '/api/contact' && $method === 'POST') {
        $data = request_data();
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $subject = trim((string) ($data['subject'] ?? ''));
        $message = trim((string) ($data['message'] ?? ''));

        if ($name === '' || $email === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_response(['ok' => false, 'error' => 'A valid email, name and message are required.'], 400);
        }

        execute_sql(
            'INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)',
            [$name, $email, $phone, $subject, $message]
        );
        json_response(['ok' => true, 'message' => "Thanks — we'll get back to you shortly."]);
    }

    if ($path === '/api/live-fuels' && $method === 'GET') {
        $fuels = fetch_all(
            'SELECT type_id AS id, name AS fuel_name, price, unit, display_order, is_active
             FROM fuel_type WHERE is_active = 1 ORDER BY display_order'
        );
        $stock = fetch_all(
            'SELECT ft.name AS fuel_name, ft.price, ft.unit,
                    COALESCE(SUM(t.level), 0) AS level,
                    COALESCE(SUM(t.capacity), 0) AS capacity
             FROM fuel_type ft
             LEFT JOIN fuel_tank t ON t.type_id = ft.type_id
             WHERE ft.is_active = 1
             GROUP BY ft.type_id, ft.name, ft.price, ft.unit
             ORDER BY ft.display_order'
        );
        json_response(['fuels' => $fuels, 'stock' => $stock]);
    }

    if ($path === '/api/customer/me' && $method === 'GET') {
        if (empty($_SESSION['customer_id'])) {
            json_response(['logged_in' => false]);
        }
        json_response([
            'logged_in' => true,
            'name' => $_SESSION['customer_name'],
            'username' => $_SESSION['customer_username'],
        ]);
    }

    if ($path === '/api/customer/register' && $method === 'POST') {
        $data = request_data();
        $name = trim((string) ($data['name'] ?? ''));
        $username = strtolower(trim((string) ($data['username'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($name === '' || $username === '' || strlen($password) < 6) {
            json_response(['ok' => false, 'error' => 'Name, username and a 6-character password are required.'], 400);
        }
        if (fetch_one('SELECT acct_id FROM user_account WHERE username = ?', [$username])) {
            json_response(['ok' => false, 'error' => 'This username is already registered.'], 409);
        }

        $connection = db();
        try {
            $connection->beginTransaction();
            execute_sql('INSERT INTO customer (name, phone) VALUES (?, ?)', [$name, $phone]);
            $customerId = (int) $connection->lastInsertId();
            execute_sql(
                "INSERT INTO user_account (username, password, role, cust_id) VALUES (?, ?, 'customer', ?)",
                [$username, password_hash($password, PASSWORD_DEFAULT), $customerId]
            );
            $accountId = (int) $connection->lastInsertId();
            execute_sql('INSERT INTO login_session (acct_id) VALUES (?)', [$accountId]);
            $connection->commit();
        } catch (PDOException $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            if ($error->getCode() === '23000') {
                json_response(['ok' => false, 'error' => 'This username is already registered.'], 409);
            }
            throw $error;
        }

        session_regenerate_id(true);
        $_SESSION['customer_id'] = $customerId;
        $_SESSION['customer_name'] = $name;
        $_SESSION['customer_username'] = $username;
        json_response(['ok' => true, 'name' => $name, 'username' => $username]);
    }

    if ($path === '/api/customer/login' && $method === 'POST') {
        $data = request_data();
        $username = strtolower(trim((string) ($data['username'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $account = fetch_one(
            "SELECT * FROM user_account WHERE username = ? AND role = 'customer'",
            [$username]
        );

        if (!$account || !password_verify($password, $account['password'])) {
            json_response(['ok' => false, 'error' => 'Invalid customer username or password.'], 401);
        }

        $customer = fetch_one('SELECT * FROM customer WHERE cust_id = ?', [$account['cust_id']]);
        execute_sql('INSERT INTO login_session (acct_id) VALUES (?)', [$account['acct_id']]);
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int) $account['cust_id'];
        $_SESSION['customer_name'] = $customer['name'] ?? $username;
        $_SESSION['customer_username'] = $username;
        json_response([
            'ok' => true,
            'name' => $_SESSION['customer_name'],
            'username' => $username,
        ]);
    }

    if ($path === '/api/customer/logout' && $method === 'POST') {
        unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_username']);
        json_response(['ok' => true]);
    }

    if ($path === '/api/feedback' && $method === 'POST') {
        $data = request_data();
        $comment = trim((string) ($data['comment'] ?? ''));
        $rating = filter_var($data['rating'] ?? 5, FILTER_VALIDATE_INT);
        if ($comment === '') {
            json_response(['ok' => false, 'error' => 'Please enter a feedback comment.'], 400);
        }
        if ($rating === false || $rating < 1 || $rating > 5) {
            json_response(['ok' => false, 'error' => 'Rating must be between 1 and 5.'], 400);
        }
        execute_sql(
            'INSERT INTO feedback (rating, comment, cust_id) VALUES (?, ?, ?)',
            [$rating, $comment, $_SESSION['customer_id'] ?? null]
        );
        json_response(['ok' => true, 'message' => 'Thank you — your feedback has been submitted.']);
    }

    admin_api_route($path, $method);
    json_response(['error' => 'Not found.'], 404);
}

function admin_api_route(string $path, string $method): void
{
    if ($path === '/admin/api/fuel-prices' && $method === 'GET') {
        json_response(fetch_all(
            'SELECT type_id AS id, name AS fuel_name, price, unit, display_order, is_active, updated_at
             FROM fuel_type ORDER BY display_order'
        ));
    }
    if ($path === '/admin/api/fuel-prices' && $method === 'POST') {
        $data = request_data();
        $name = trim((string) ($data['fuel_name'] ?? ''));
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($name === '' || $price === false || $price < 0) {
            json_response(['ok' => false, 'error' => 'Fuel name and a valid non-negative price are required.'], 400);
        }
        execute_sql(
            'INSERT INTO fuel_type (name, price, unit, display_order, is_active) VALUES (?, ?, ?, ?, 1)',
            [$name, $price, (string) ($data['unit'] ?? 'Litre'), (int) ($data['display_order'] ?? 0)]
        );
        json_response(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    }

    if (preg_match('#^/admin/api/fuel-prices/(\d+)$#', $path, $match)) {
        $id = (int) $match[1];
        if ($method === 'DELETE') {
            execute_sql('DELETE FROM fuel_type WHERE type_id = ?', [$id]);
            json_response(['ok' => true]);
        }
        if ($method === 'PUT') {
            $data = request_data();
            $name = trim((string) ($data['fuel_name'] ?? ''));
            $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($name === '' || $price === false || $price < 0) {
                json_response(['ok' => false, 'error' => 'Fuel name and a valid non-negative price are required.'], 400);
            }
            execute_sql(
                'UPDATE fuel_type SET name=?, price=?, unit=?, display_order=?, is_active=? WHERE type_id=?',
                [
                    $name,
                    $price,
                    (string) ($data['unit'] ?? 'Litre'),
                    (int) ($data['display_order'] ?? 0),
                    !empty($data['is_active']) ? 1 : 0,
                    $id,
                ]
            );
            json_response(['ok' => true]);
        }
    }

    if ($path === '/admin/api/services' && $method === 'GET') {
        json_response(fetch_all('SELECT * FROM services ORDER BY display_order'));
    }
    if ($path === '/admin/api/services' && $method === 'POST') {
        $data = request_data();
        execute_sql(
            'INSERT INTO services (title, description, icon, display_order, is_active) VALUES (?, ?, ?, ?, 1)',
            [
                trim((string) ($data['title'] ?? '')),
                (string) ($data['description'] ?? ''),
                (string) ($data['icon'] ?? 'fuel'),
                (int) ($data['display_order'] ?? 0),
            ]
        );
        json_response(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    }
    if (preg_match('#^/admin/api/services/(\d+)$#', $path, $match)) {
        $id = (int) $match[1];
        if ($method === 'DELETE') {
            execute_sql('DELETE FROM services WHERE id = ?', [$id]);
            json_response(['ok' => true]);
        }
        if ($method === 'PUT') {
            $data = request_data();
            execute_sql(
                'UPDATE services SET title=?, description=?, icon=?, display_order=?, is_active=? WHERE id=?',
                [
                    trim((string) ($data['title'] ?? '')),
                    (string) ($data['description'] ?? ''),
                    (string) ($data['icon'] ?? 'fuel'),
                    (int) ($data['display_order'] ?? 0),
                    !empty($data['is_active']) ? 1 : 0,
                    $id,
                ]
            );
            json_response(['ok' => true]);
        }
    }

    if ($path === '/admin/api/testimonials' && $method === 'GET') {
        json_response(fetch_all('SELECT * FROM testimonials ORDER BY created_at DESC'));
    }
    if ($path === '/admin/api/testimonials' && $method === 'POST') {
        $data = request_data();
        execute_sql(
            'INSERT INTO testimonials (customer_name, message, rating, is_active) VALUES (?, ?, ?, 1)',
            [
                trim((string) ($data['customer_name'] ?? '')),
                trim((string) ($data['message'] ?? '')),
                (int) ($data['rating'] ?? 5),
            ]
        );
        json_response(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    }
    if (preg_match('#^/admin/api/testimonials/(\d+)$#', $path, $match)) {
        $id = (int) $match[1];
        if ($method === 'DELETE') {
            execute_sql('DELETE FROM testimonials WHERE id = ?', [$id]);
            json_response(['ok' => true]);
        }
        if ($method === 'PUT') {
            $data = request_data();
            execute_sql(
                'UPDATE testimonials SET customer_name=?, message=?, rating=?, is_active=? WHERE id=?',
                [
                    trim((string) ($data['customer_name'] ?? '')),
                    trim((string) ($data['message'] ?? '')),
                    (int) ($data['rating'] ?? 5),
                    !empty($data['is_active']) ? 1 : 0,
                    $id,
                ]
            );
            json_response(['ok' => true]);
        }
    }

    if ($path === '/admin/api/settings' && $method === 'GET') {
        $settings = fetch_all('SELECT setting_key, setting_value FROM site_settings');
        $result = [];
        foreach ($settings as $setting) {
            $result[$setting['setting_key']] = $setting['setting_value'];
        }
        json_response($result);
    }
    if ($path === '/admin/api/settings' && $method === 'POST') {
        foreach (request_data() as $key => $value) {
            if (!is_scalar($value)) {
                continue;
            }
            execute_sql(
                'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                [(string) $key, (string) $value]
            );
        }
        json_response(['ok' => true]);
    }

    if ($path === '/admin/api/messages' && $method === 'GET') {
        json_response(fetch_all('SELECT * FROM contact_messages ORDER BY created_at DESC'));
    }
    if (preg_match('#^/admin/api/messages/(\d+)$#', $path, $match)) {
        $id = (int) $match[1];
        if ($method === 'DELETE') {
            execute_sql('DELETE FROM contact_messages WHERE id = ?', [$id]);
            json_response(['ok' => true]);
        }
        if ($method === 'PUT') {
            execute_sql('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$id]);
            json_response(['ok' => true]);
        }
    }

    if ($path === '/admin/api/change-password' && $method === 'POST') {
        $data = request_data();
        $admin = fetch_one('SELECT * FROM admins WHERE admin_id = ?', [$_SESSION['admin_id']]);
        if (!$admin || !password_verify((string) ($data['current_password'] ?? ''), $admin['password_hash'])) {
            json_response(['ok' => false, 'error' => 'Current password is incorrect.'], 400);
        }
        $newPassword = (string) ($data['new_password'] ?? '');
        if (strlen($newPassword) < 8) {
            json_response(['ok' => false, 'error' => 'New password must be at least 8 characters.'], 400);
        }
        execute_sql(
            'UPDATE admins SET password_hash = ? WHERE admin_id = ?',
            [password_hash($newPassword, PASSWORD_DEFAULT), $_SESSION['admin_id']]
        );
        json_response(['ok' => true]);
    }

    if ($path === '/admin/api/customers' && $method === 'GET') {
        json_response(fetch_all(
            'SELECT c.cust_id, c.name, c.phone, COUNT(v.veh_id) AS vehicle_count
             FROM customer c LEFT JOIN vehicle v ON v.cust_id = c.cust_id
             GROUP BY c.cust_id, c.name, c.phone ORDER BY c.name'
        ));
    }
    if ($path === '/admin/api/customers' && $method === 'POST') {
        $data = request_data();
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            json_response(['ok' => false, 'error' => 'Customer name is required.'], 400);
        }
        execute_sql('INSERT INTO customer (name, phone) VALUES (?, ?)', [$name, trim((string) ($data['phone'] ?? ''))]);
        json_response(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    }
    if (preg_match('#^/admin/api/customers/(\d+)$#', $path, $match)) {
        $id = (int) $match[1];
        if ($method === 'DELETE') {
            execute_sql('DELETE FROM customer WHERE cust_id = ?', [$id]);
            json_response(['ok' => true]);
        }
        if ($method === 'PUT') {
            $data = request_data();
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                json_response(['ok' => false, 'error' => 'Customer name is required.'], 400);
            }
            execute_sql(
                'UPDATE customer SET name=?, phone=? WHERE cust_id=?',
                [$name, trim((string) ($data['phone'] ?? '')), $id]
            );
            json_response(['ok' => true]);
        }
    }

    if ($path === '/admin/api/fuel-stock' && $method === 'GET') {
        json_response(fetch_all(
            'SELECT t.tank_id, t.capacity, t.level, ft.type_id, ft.name AS fuel_name, ft.price, ft.unit,
                    fs.name AS station_name,
                    ROUND((t.level * 100.0 / NULLIF(t.capacity, 0)), 1) AS percentage
             FROM fuel_tank t
             LEFT JOIN fuel_type ft ON ft.type_id = t.type_id
             LEFT JOIN fuel_station fs ON fs.station_id = t.station_id
             ORDER BY t.tank_id'
        ));
    }
    if ($path === '/admin/api/fuel-stock' && $method === 'POST') {
        $data = request_data();
        $tankId = (int) ($data['tank_id'] ?? 0);
        $capacity = max(0, (float) ($data['capacity'] ?? 0));
        $level = max(0, (float) ($data['level'] ?? 0));
        $typeId = !empty($data['type_id']) ? (int) $data['type_id'] : null;
        if ($tankId > 0) {
            execute_sql(
                'UPDATE fuel_tank SET capacity=?, level=?, type_id=? WHERE tank_id=?',
                [$capacity, $level, $typeId, $tankId]
            );
            json_response(['ok' => true]);
        }
        execute_sql(
            'INSERT INTO fuel_tank (capacity, level, station_id, type_id) VALUES (?, ?, ?, ?)',
            [$capacity, $level, !empty($data['station_id']) ? (int) $data['station_id'] : null, $typeId]
        );
        json_response(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    }

    if ($path === '/admin/api/staff' && $method === 'GET') {
        $employees = fetch_all(
            'SELECT e.emp_id, e.name, e.job_role, e.admin_id, e.station_id, fs.name AS station_name
             FROM employee e LEFT JOIN fuel_station fs ON fs.station_id = e.station_id ORDER BY e.name'
        );
        $admins = fetch_all('SELECT admin_id, username, name, phone, created_at FROM admins ORDER BY name');
        json_response(['employees' => $employees, 'admins' => $admins]);
    }
    if ($path === '/admin/api/staff' && $method === 'POST') {
        $data = request_data();
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            json_response(['ok' => false, 'error' => 'Employee name is required.'], 400);
        }
        execute_sql(
            'INSERT INTO employee (name, job_role, admin_id, station_id) VALUES (?, ?, ?, ?)',
            [
                $name,
                trim((string) ($data['job_role'] ?? '')),
                !empty($data['admin_id']) ? (int) $data['admin_id'] : null,
                !empty($data['station_id']) ? (int) $data['station_id'] : null,
            ]
        );
        json_response(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    }
    if (preg_match('#^/admin/api/staff/(\d+)$#', $path, $match)) {
        $id = (int) $match[1];
        if ($method === 'DELETE') {
            execute_sql('DELETE FROM employee WHERE emp_id = ?', [$id]);
            json_response(['ok' => true]);
        }
        if ($method === 'PUT') {
            $data = request_data();
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                json_response(['ok' => false, 'error' => 'Employee name is required.'], 400);
            }
            execute_sql(
                'UPDATE employee SET name=?, job_role=?, admin_id=?, station_id=? WHERE emp_id=?',
                [
                    $name,
                    trim((string) ($data['job_role'] ?? '')),
                    !empty($data['admin_id']) ? (int) $data['admin_id'] : null,
                    !empty($data['station_id']) ? (int) $data['station_id'] : null,
                    $id,
                ]
            );
            json_response(['ok' => true]);
        }
    }
}
