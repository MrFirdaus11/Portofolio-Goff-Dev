<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/functions.php';

$tables = ['admins', 'projects', 'contact_messages', 'activity_logs', 'password_resets', 'site_settings'];
$output = "-- Database Export — portofolio\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";

// Get all tables
foreach ($tables as $table) {
    // Create table
    $createResult = $mysqli->query("SHOW CREATE TABLE `$table`");
    if ($createResult) {
        $row = $createResult->fetch_assoc();
        $output .= $row['Create Table'] . ";\n\n";
    }

    // Insert data
    $dataResult = $mysqli->query("SELECT * FROM `$table`");
    if ($dataResult && $dataResult->num_rows > 0) {
        $columns = array_keys($dataResult->fetch_assoc());
        $dataResult->data_seek(0);

        while ($row = $dataResult->fetch_assoc()) {
            $values = [];
            foreach ($columns as $col) {
                $val = $row[$col];
                if ($val === null) {
                    $values[] = 'NULL';
                } else {
                    $values[] = "'" . $mysqli->real_escape_string((string) $val) . "'";
                }
            }
            $output .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
        }
        $output .= "\n";
    }
}

log_activity($mysqli, $_SESSION['admin_id'], 'db_export', 'Database diexpor');

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="portofolio_backup_' . date('Y-m-d') . '.sql"');
echo $output;
exit;
