<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: messages.php');
    exit;
}

if (!verify_csrf_token()) {
    csrf_die();
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id > 0) {
    $stmt = $mysqli->prepare('DELETE FROM contact_messages WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    log_activity($mysqli, $_SESSION['admin_id'], 'message_deleted', 'ID ' . $id);
}

header('Location: messages.php?status=deleted');
exit;
