<?php
session_start();
$aid = $_SESSION['admin_id'] ?? 0;
$_SESSION = [];
session_destroy();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
log_activity($mysqli, (int) $aid, 'logout', 'Admin logout');
header('Location: login.php');
exit;
