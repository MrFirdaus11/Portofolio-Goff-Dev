<?php
$pageTitle = 'Ganti Password';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../includes/functions.php';

$errors = [];
$success = false;

if (is_post()) {
    if (!verify_csrf_token()) {
        csrf_die();
    }

    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($current === '' || $new === '' || $confirm === '') {
        $errors[] = 'Semua field wajib diisi.';
    } elseif ($new !== $confirm) {
        $errors[] = 'Password baru dan konfirmasi tidak cocok.';
    } elseif (strlen($new) < 6) {
        $errors[] = 'Password baru minimal 6 karakter.';
    } else {
        $stmt = $mysqli->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->bind_param('i', $_SESSION['admin_id']);
        $stmt->execute();
        $stmt->bind_result($currentHash);
        if ($stmt->fetch() && password_verify($current, $currentHash)) {
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $update = $mysqli->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
            $update->bind_param('si', $newHash, $_SESSION['admin_id']);
            if ($update->execute()) {
                log_activity($mysqli, $_SESSION['admin_id'], 'password_changed', 'Password diganti');
                $success = true;
            } else {
                $errors[] = 'Gagal mengganti password.';
            }
        } else {
            $errors[] = 'Password saat ini salah.';
        }
    }
}
?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h1>Ganti Password</h1>
            <p class="muted">Ubah password akun admin kamu.</p>
        </div>
        <a class="btn ghost" href="dashboard.php">Kembali</a>
    </div>

    <?php if ($success) : ?>
        <div class="notice success">Password berhasil diganti.</div>
    <?php endif; ?>

    <?php if (!empty($errors)) : ?>
        <div class="notice error">
            <?php foreach ($errors as $err) : ?>
                <p><?php echo e($err); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" class="form-stack" style="max-width:400px">
        <?php echo csrf_field(); ?>
        <label>
            Password Saat Ini
            <input type="password" name="current_password" required>
        </label>
        <label>
            Password Baru
            <input type="password" name="new_password" required minlength="6">
        </label>
        <label>
            Konfirmasi Password Baru
            <input type="password" name="confirm_password" required minlength="6">
        </label>
        <button type="submit" class="btn primary">Ganti Password</button>
    </form>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
