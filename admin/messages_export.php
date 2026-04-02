<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="messages.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Nama', 'Email', 'Pesan', 'Dibuat']);

$result = $mysqli->query('SELECT id, name, email, message, created_at FROM contact_messages ORDER BY created_at DESC');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [$row['id'], $row['name'], $row['email'], $row['message'], $row['created_at']]);
    }
}

log_activity($mysqli, $_SESSION['admin_id'], 'export_messages', 'Export CSV pesan');
exit;
