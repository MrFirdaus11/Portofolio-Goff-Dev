<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$hasAdmin = false;
$result = $mysqli->query('SELECT id FROM admins LIMIT 1');
if ($result && $result->num_rows > 0) {
    $hasAdmin = true;
}

$errors = [];
$username = '';

if (is_post()) {
    if (!verify_csrf_token()) {
        csrf_die();
    }
    $action = $_POST['action'] ?? 'login';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($action === 'create_admin') {
        if ($hasAdmin) {
            $errors[] = 'Admin sudah tersedia. Silakan login.';
        } elseif ($username === '' || strlen($password) < 6) {
            $errors[] = 'Username dan password minimal 6 karakter.';
        } else {
            $check = $mysqli->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
            $check->bind_param('s', $username);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $errors[] = 'Username sudah digunakan.';
            }
        }

        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
            $stmt->bind_param('ss', $username, $hash);
            if ($stmt->execute()) {
                $_SESSION['admin_id'] = $mysqli->insert_id;
                $_SESSION['admin_username'] = $username;
                log_activity($mysqli, $_SESSION['admin_id'], 'setup_admin', 'Admin pertama dibuat');
                header('Location: dashboard.php');
                exit;
            }
            $errors[] = 'Gagal membuat admin. Coba lagi.';
        }
    } else {
        if (!check_rate_limit('login', 5, 15)) {
            $errors[] = 'Terlalu banyak percobaan login. Silakan coba lagi nanti.';
        } elseif ($username === '' || $password === '') {
            $errors[] = 'Masukkan username dan password.';
        } else {
            $stmt = $mysqli->prepare('SELECT id, password_hash FROM admins WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $stmt->bind_result($adminId, $passwordHash);
            if ($stmt->fetch() && password_verify($password, $passwordHash)) {
                $stmt->close();
                $_SESSION['admin_id'] = $adminId;
                $_SESSION['admin_username'] = $username;
                log_activity($mysqli, $adminId, 'login', 'Login berhasil');
                header('Location: dashboard.php');
                exit;
            }
            $errors[] = 'Login gagal. Cek kembali data kamu.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Portofolio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="auth-body">
    <div class="auth-card">
        <h1><?php echo $hasAdmin ? 'Masuk Admin' : 'Setup Admin'; ?></h1>
        <p class="muted">Gunakan akun admin untuk mengelola proyek dan pesan.</p>

        <?php if (!empty($errors)) : ?>
            <div class="notice error">
                <?php foreach ($errors as $error) : ?>
                    <p><?php echo e($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($hasAdmin) : ?>
            <form method="post" class="form-stack">
                <input type="hidden" name="action" value="login">
                <?php echo csrf_field(); ?>
                <label>
                    Username
                    <input type="text" name="username" value="<?php echo e($username); ?>" required>
                </label>
                <label>
                    Password
                    <input type="password" name="password" required>
                </label>
                <button type="submit" class="btn primary">Masuk</button>
            </form>
            <a class="text-link" href="password_forgot.php">Lupa password?</a>
        <?php else : ?>
            <form method="post" class="form-stack">
                <input type="hidden" name="action" value="create_admin">
                <?php echo csrf_field(); ?>
                <label>
                    Username
                    <input type="text" name="username" value="<?php echo e($username); ?>" required>
                </label>
                <label>
                    Password (min 6 karakter)
                    <input type="password" name="password" required>
                </label>
                <button type="submit" class="btn primary">Buat Admin</button>
            </form>
        <?php endif; ?>

        <a class="text-link" href="../index.php">Kembali ke website</a>
    </div>
</body>
</html>
