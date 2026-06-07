<?php
require_once __DIR__ . '/../_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
$pageTitle = $pageTitle ?? 'Admin';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?> | Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-shell">
        <header class="admin-header">
            <div class="admin-brand">Admin Portofolio</div>
            <nav class="admin-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="projects.php">Proyek</a>
                <a href="messages.php">Pesan</a>
                <a href="settings.php">Pengaturan</a>
                <a href="password_change.php">Ganti Password</a>
                <a href="db_export.php">Backup DB</a>
                <a href="logout.php" class="danger-link" onclick="return confirm('Yakin ingin logout?')">Logout</a>
            </nav>
        </header>
        <main class="admin-main">
