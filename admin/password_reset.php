<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();
$token = $_GET['token'] ?? '';
$errors = [];
$successMessage = '';

if ($token === '') {
    $errors[] = 'Token tidak valid.';
} else {
    $stmt = $mysqli->prepare('SELECT pr.id, pr.admin_id, a.username, pr.expires_at FROM password_resets pr JOIN admins a ON pr.admin_id = a.id WHERE pr.token = ? LIMIT 1');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $stmt->bind_result($resetId, $adminId, $username, $expiresAt);
    $hasToken = $stmt->fetch();
}

if (is_post() && isset($hasToken) && $hasToken) {
    if (!verify_csrf_token()) {
        csrf_die();
    }
    if (!check_rate_limit('reset_password', 3, 15)) {
        $errors[] = 'Terlalu banyak percobaan. Silakan coba lagi nanti.';
    } else {
        $password = $_POST['password'] ?? '';
        if (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        } elseif (new DateTime() > new DateTime($expiresAt)) {
            $errors[] = 'Token sudah kedaluwarsa.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $update = $mysqli->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
            $update->bind_param('si', $hash, $adminId);
            if ($update->execute()) {
                $mysqli->query('DELETE FROM password_resets WHERE id = ' . (int) $resetId);
                log_activity($mysqli, $adminId, 'password_reset', 'Password direset dengan token');
                $successMessage = 'Password berhasil direset. Silakan login kembali.';
            } else {
                $errors[] = 'Gagal reset password.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password | Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="auth-body">
    <div class="auth-card">
        <h1>Reset Password</h1>
        <p class="muted">Token berlaku 1 jam sejak dibuat.</p>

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
                <a class="text-link" href="login.php">Kembali ke login</a>
            </div>
        <?php endif; ?>

        <?php if (isset($hasToken) && $hasToken && $successMessage === '') : ?>
            <form method="post" class="form-stack">
                <?php echo csrf_field(); ?>
                <label>
                    Username
                    <input type="text" value="<?php echo e($username); ?>" disabled>
                </label>
                <label>
                    Password baru
                    <input type="password" name="password" required>
                </label>
                <button type="submit" class="btn primary">Reset</button>
            </form>
        <?php elseif (!isset($hasToken) || !$hasToken) : ?>
            <p class="muted">Token tidak ditemukan atau sudah digunakan.</p>
        <?php endif; ?>

        <a class="text-link" href="login.php">Kembali ke login</a>
    </div>
</body>
</html>
