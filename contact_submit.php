<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $email === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: index.php?error=validation#contact');
    exit;
}

$stmt = $mysqli->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)');
if (!$stmt) {
    header('Location: index.php?error=db#contact');
    exit;
}

$stmt->bind_param('sss', $name, $email, $message);
if (!$stmt->execute()) {
    header('Location: index.php?error=db#contact');
    exit;
}

log_activity($mysqli, 0, 'contact_message', $name . ' - ' . $email);

header('Location: index.php?sent=1#contact');
exit;
