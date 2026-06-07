<?php
function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function is_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function log_activity(mysqli $mysqli, $adminId, string $action, string $details = '')
{
    $stmt = $mysqli->prepare('INSERT INTO activity_logs (admin_id, action, details) VALUES (?, ?, ?)');
    if ($stmt) {
        $stmt->bind_param('iss', $adminId, $action, $details);
        $stmt->execute();
    }
}

function get_settings(mysqli $mysqli): array
{
    $settings = [];
    $result = $mysqli->query('SELECT setting_key, setting_value FROM site_settings');
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings;
}

function get_setting(array $settings, string $key, string $default = ''): string
{
    return $settings[$key] ?? $default;
}

function generate_csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . generate_csrf_token() . '">';
}

function verify_csrf_token(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $token = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if ($token === '' || $expected === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

function csrf_die()
{
    http_response_code(419);
    die('Session expired atau token tidak valid. Silakan refresh halaman.');
}

function check_rate_limit(string $action, int $maxAttempts = 5, int $windowMinutes = 15): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $key = 'rate_' . $action;
    $now = time();
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = [];
    }
    $_SESSION[$key] = array_filter($_SESSION[$key], function ($t) use ($now, $windowMinutes) {
        return $t > $now - ($windowMinutes * 60);
    });
    if (count($_SESSION[$key]) >= $maxAttempts) {
        return false;
    }
    $_SESSION[$key][] = $now;
    return true;
}

