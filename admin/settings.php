<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$settings = get_settings($mysqli);
$saved = false;
$errors = [];

if (is_post()) {
    if (!verify_csrf_token()) {
        csrf_die();
    }
    $fields = [
        'site_name', 'site_title', 'site_bio',
        'social_github', 'social_linkedin', 'social_instagram', 'social_email',
        'about_p1', 'about_p2', 'about_p3', 'about_tags',
        'service1_title', 'service1_desc', 'service1_tags',
        'service2_title', 'service2_desc', 'service2_tags',
        'service3_title', 'service3_desc', 'service3_tags',
        'resume_url',
        'contact_text', 'footer_text'
    ];

    $stmt = $mysqli->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');

    if ($stmt) {
        foreach ($fields as $key) {
            $value = trim($_POST[$key] ?? '');
            $stmt->bind_param('ss', $key, $value);
            $stmt->execute();
            $settings[$key] = $value;
        }
        log_activity($mysqli, $_SESSION['admin_id'], 'settings_updated', 'Pengaturan situs diperbarui');
        $saved = true;
    } else {
        $errors[] = 'Gagal menyimpan pengaturan.';
    }
}

$pageTitle = 'Pengaturan';
require_once __DIR__ . '/partials/header.php';

function s($settings, $key, $default = '') {
    return htmlspecialchars($settings[$key] ?? $default, ENT_QUOTES, 'UTF-8');
}
?>

<?php if ($saved) : ?>
    <div class="notice success">Pengaturan berhasil diperbarui.</div>
<?php endif; ?>
<?php if (!empty($errors)) : ?>
    <div class="notice error">
        <?php foreach ($errors as $err) : ?>
            <p><?php echo e($err); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" class="form-stack">

    <!-- IDENTITAS SITUS -->
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Identitas Situs</h2>
                <p class="muted">Nama, judul, dan bio yang tampil di sidebar.</p>
            </div>
        </div>
        <div class="form-stack">
            <label>
                Nama Situs
                <input type="text" name="site_name" value="<?php echo s($settings, 'site_name', 'Portofolio'); ?>" required>
            </label>
            <label>
                Subtitle / Title
                <input type="text" name="site_title" value="<?php echo s($settings, 'site_title', 'Web Designer & Developer'); ?>" required>
            </label>
            <label>
                Bio Singkat
                <textarea name="site_bio" rows="3"><?php echo s($settings, 'site_bio'); ?></textarea>
            </label>
        </div>
    </section>

    <!-- SOCIAL LINKS -->
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Social Links</h2>
                <p class="muted">URL ikon social media di sidebar. Kosongkan untuk sembunyikan.</p>
            </div>
        </div>
        <div class="form-stack">
            <label>
                GitHub URL
                <input type="url" name="social_github" value="<?php echo s($settings, 'social_github'); ?>" placeholder="https://github.com/username">
            </label>
            <label>
                LinkedIn URL
                <input type="url" name="social_linkedin" value="<?php echo s($settings, 'social_linkedin'); ?>" placeholder="https://linkedin.com/in/username">
            </label>
            <label>
                Instagram URL
                <input type="url" name="social_instagram" value="<?php echo s($settings, 'social_instagram'); ?>" placeholder="https://instagram.com/username">
            </label>
            <label>
                Email
                <input type="email" name="social_email" value="<?php echo s($settings, 'social_email'); ?>" placeholder="hello@example.com">
            </label>
        </div>
    </section>

    <!-- TENTANG -->
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Section Tentang</h2>
                <p class="muted">Teks dan skill tags di section About.</p>
            </div>
        </div>
        <div class="form-stack">
            <label>
                Paragraf 1
                <textarea name="about_p1" rows="3"><?php echo s($settings, 'about_p1'); ?></textarea>
            </label>
            <label>
                Paragraf 2
                <textarea name="about_p2" rows="3"><?php echo s($settings, 'about_p2'); ?></textarea>
            </label>
            <label>
                Paragraf 3
                <textarea name="about_p3" rows="3"><?php echo s($settings, 'about_p3'); ?></textarea>
            </label>
            <label>
                Skill Tags <span class="muted">(pisahkan dengan koma)</span>
                <input type="text" name="about_tags" value="<?php echo s($settings, 'about_tags'); ?>" placeholder="UX Research,UI Design,Web Development">
            </label>
        </div>
    </section>

    <!-- RESUME LINK -->
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Link Résumé / CV</h2>
                <p class="muted">URL ke file résumé atau CV (Google Drive, PDF, dll). Kosongkan untuk sembunyikan.</p>
            </div>
        </div>
        <div class="form-stack">
            <label>
                URL Résumé
                <input type="url" name="resume_url" value="<?php echo s($settings, 'resume_url'); ?>" placeholder="https://drive.google.com/file/d/...">
            </label>
        </div>
    </section>

    <!-- LAYANAN 1 -->
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Layanan 1</h2>
                <p class="muted">Layanan pertama yang ditampilkan.</p>
            </div>
        </div>
        <div class="form-stack">
            <label>
                Judul
                <input type="text" name="service1_title" value="<?php echo s($settings, 'service1_title'); ?>">
            </label>
            <label>
                Deskripsi
                <textarea name="service1_desc" rows="3"><?php echo s($settings, 'service1_desc'); ?></textarea>
            </label>
            <label>
                Tags <span class="muted">(pisahkan dengan koma)</span>
                <input type="text" name="service1_tags" value="<?php echo s($settings, 'service1_tags'); ?>">
            </label>
        </div>
    </section>

    <!-- LAYANAN 2 -->
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Layanan 2</h2>
                <p class="muted">Layanan kedua yang ditampilkan.</p>
            </div>
        </div>
        <div class="form-stack">
            <label>
                Judul
                <input type="text" name="service2_title" value="<?php echo s($settings, 'service2_title'); ?>">
            </label>
            <label>
                Deskripsi
                <textarea name="service2_desc" rows="3"><?php echo s($settings, 'service2_desc'); ?></textarea>
            </label>
            <label>
                Tags <span class="muted">(pisahkan dengan koma)</span>
                <input type="text" name="service2_tags" value="<?php echo s($settings, 'service2_tags'); ?>">
            </label>
        </div>
    </section>

    <!-- LAYANAN 3 -->
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Layanan 3</h2>
                <p class="muted">Layanan ketiga yang ditampilkan.</p>
            </div>
        </div>
        <div class="form-stack">
            <label>
                Judul
                <input type="text" name="service3_title" value="<?php echo s($settings, 'service3_title'); ?>">
            </label>
            <label>
                Deskripsi
                <textarea name="service3_desc" rows="3"><?php echo s($settings, 'service3_desc'); ?></textarea>
            </label>
            <label>
                Tags <span class="muted">(pisahkan dengan koma)</span>
                <input type="text" name="service3_tags" value="<?php echo s($settings, 'service3_tags'); ?>">
            </label>
        </div>
    </section>

    <!-- KONTAK & FOOTER -->
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Kontak &amp; Footer</h2>
                <p class="muted">Teks di section kontak dan footer.</p>
            </div>
        </div>
        <div class="form-stack">
            <label>
                Teks Kontak
                <textarea name="contact_text" rows="3"><?php echo s($settings, 'contact_text'); ?></textarea>
            </label>
            <label>
                Teks Footer
                <input type="text" name="footer_text" value="<?php echo s($settings, 'footer_text'); ?>">
            </label>
        </div>
    </section>

    <?php echo csrf_field(); ?>
    <button type="submit" class="btn primary">Simpan Semua Pengaturan</button>
</form>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
