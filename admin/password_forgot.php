<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();
$successMessage = '';
$errors = [];
$username = '';

if (is_post()) {
    if (!verify_csrf_token()) {
        csrf_die();
    }
    $username = trim($_POST['username'] ?? '');
    if ($username === '') {
        $errors[] = 'Masukkan username.';
    } elseif (!check_rate_limit('forgot_password', 3, 15)) {
        $errors[] = 'Terlalu banyak percobaan. Silakan coba lagi nanti.';
    } else {
        $stmt = $mysqli->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->bind_result($adminId);
        if ($stmt->fetch()) {
            $token = bin2hex(random_bytes(32));
            $expires = (new DateTime('+1 hour'))->format('Y-m-d H:i:s');
            $insert = $mysqli->prepare('INSERT INTO password_resets (admin_id, token, expires_at) VALUES (?, ?, ?)');
            $insert->bind_param('iss', $adminId, $token, $expires);
            if ($insert->execute()) {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
                $resetLink = $baseUrl . 'password_reset.php?token=' . $token;
                $successMessage = 'Salin link reset ini lalu buka di browser: ' . $resetLink;
                log_activity($mysqli, $adminId, 'password_reset_requested', 'Token dibuat');
            } else {
                $errors[] = 'Gagal membuat token reset.';
            }
        } else {
            $errors[] = 'Username tidak ditemukan.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password | Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="auth-body">
    <div class="auth-card">
        <h1>Lupa Password</h1>
        <p class="muted">Masukkan username admin untuk membuat link reset (berlaku 1 jam).</p>

        <?php if (!empty($errors)) : ?>
            <div class="notice error">
                <?php foreach ($errors as $error) : ?>
                    <p><?php echo e($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($successMessage !== '') : ?>
            <div class="notice success">
                <p><?php echo e($successMessage); ?></p>
            </div>
        <?php endif; ?>

        <form method="post" class="form-stack">
            <label>
                Username
                <input type="text" name="username" value="<?php echo e($username); ?>" required>
            </label>
            <?php echo csrf_field(); ?>
            <button type="submit" class="btn primary">Buat Link Reset</button>
        </form>

        <a class="text-link" href="login.php">Kembali ke login</a>
    </div>
</body>
</html>
