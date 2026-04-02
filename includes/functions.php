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

