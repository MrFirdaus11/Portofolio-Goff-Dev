<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Load settings
$settings = get_settings($mysqli);

$projects = [];
$result = $mysqli->query("SELECT id, title, description, image_url, project_link, category, created_at FROM projects WHERE status = 'published' ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $projects[] = $row;
    }
}

$sent = isset($_GET['sent']);
$error = $_GET['error'] ?? '';
$errorMessage = '';
if ($error === 'validation') {
    $errorMessage = 'Mohon lengkapi semua field dengan benar.';
} elseif ($error === 'db') {
    $errorMessage = 'Maaf, terjadi kendala saat menyimpan pesan.';
} elseif ($error === 'csrf') {
    $errorMessage = 'Sesi habis. Silakan muat ulang halaman dan coba lagi.';
} elseif ($error === 'ratelimit') {
    $errorMessage = 'Terlalu banyak percobaan. Silakan coba lagi dalam 30 menit.';
}

// Helper to get tags as array
function tags_array(array $settings, string $key): array {
    $val = $settings[$key] ?? '';
    if ($val === '') return [];
    return array_map('trim', explode(',', $val));
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e(get_setting($settings, 'site_name', 'Portofolio')); ?></title>
    <meta name="description" content="<?php echo e(get_setting($settings, 'site_title')); ?> — <?php echo e(get_setting($settings, 'site_bio')); ?>">
    <meta property="og:title" content="<?php echo e(get_setting($settings, 'site_name', 'Portofolio')); ?>">
    <meta property="og:description" content="<?php echo e(get_setting($settings, 'site_title')); ?> — <?php echo e(get_setting($settings, 'site_bio')); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo e(($_SERVER['HTTPS'] ?? 'off') !== 'off' ? 'https' : 'http') . '://' . e($_SERVER['HTTP_HOST']) . e($_SERVER['REQUEST_URI']); ?>">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><rect width='48' height='48' rx='8' fill='%2364ffda'/><text x='24' y='32' text-anchor='middle' font-size='28' font-weight='700' font-family='sans-serif' fill='%230a192f'>P</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="layout">
        <!-- ===== LEFT SIDEBAR ===== -->
        <header class="sidebar">
            <div class="sidebar-top">
                <h1 class="name"><a href="/"><?php echo e(get_setting($settings, 'site_name', 'Portofolio')); ?></a></h1>
                <p class="title"><?php echo e(get_setting($settings, 'site_title', 'Web Designer & Developer')); ?></p>
                <p class="bio"><?php echo e(get_setting($settings, 'site_bio')); ?></p>

                <nav class="sidebar-nav" id="sidebar-nav">
                    <a href="#about" data-section="about">Tentang</a>
                    <a href="#services" data-section="services">Layanan</a>
                    <a href="#projects" data-section="projects">Proyek</a>
                    <a href="#contact" data-section="contact">Kontak</a>
                </nav>
            </div>

            <div class="social-links">
                <?php $github = get_setting($settings, 'social_github'); if ($github && $github !== '#') : ?>
                <a href="<?php echo e($github); ?>" aria-label="GitHub" target="_blank" rel="noopener">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
                </a>
                <?php endif; ?>
                <?php $linkedin = get_setting($settings, 'social_linkedin'); if ($linkedin && $linkedin !== '#') : ?>
                <a href="<?php echo e($linkedin); ?>" aria-label="LinkedIn" target="_blank" rel="noopener">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                </a>
                <?php endif; ?>
                <?php $instagram = get_setting($settings, 'social_instagram'); if ($instagram && $instagram !== '#') : ?>
                <a href="<?php echo e($instagram); ?>" aria-label="Instagram" target="_blank" rel="noopener">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 0C8.74 0 8.333.015 7.053.072 5.775.132 4.905.333 4.14.63c-.789.306-1.459.717-2.126 1.384S.935 3.35.63 4.14C.333 4.905.131 5.775.072 7.053.012 8.333 0 8.74 0 12s.015 3.667.072 4.947c.06 1.277.261 2.148.558 2.913.306.788.717 1.459 1.384 2.126.667.666 1.336 1.079 2.126 1.384.766.296 1.636.499 2.913.558C8.333 23.988 8.74 24 12 24s3.667-.015 4.947-.072c1.277-.06 2.148-.262 2.913-.558.788-.306 1.459-.718 2.126-1.384.666-.667 1.079-1.335 1.384-2.126.296-.765.499-1.636.558-2.913.06-1.28.072-1.687.072-4.947s-.015-3.667-.072-4.947c-.06-1.277-.262-2.149-.558-2.913-.306-.789-.718-1.459-1.384-2.126C21.319 1.347 20.651.935 19.86.63c-.765-.297-1.636-.499-2.913-.558C15.667.012 15.26 0 12 0zm0 2.16c3.203 0 3.585.016 4.85.071 1.17.055 1.805.249 2.227.415.562.217.96.477 1.382.896.419.42.679.819.896 1.381.164.422.36 1.057.413 2.227.057 1.266.07 1.646.07 4.85s-.015 3.585-.074 4.85c-.061 1.17-.256 1.805-.421 2.227-.224.562-.479.96-.899 1.382-.419.419-.824.679-1.38.896-.42.164-1.065.36-2.235.413-1.274.057-1.649.07-4.859.07-3.211 0-3.586-.015-4.859-.074-1.171-.061-1.816-.256-2.236-.421-.569-.224-.96-.479-1.379-.899-.421-.419-.69-.824-.9-1.38-.165-.42-.359-1.065-.42-2.235-.045-1.26-.061-1.649-.061-4.844 0-3.196.016-3.586.061-4.861.061-1.17.255-1.814.42-2.234.21-.57.479-.96.9-1.381.419-.419.81-.689 1.379-.898.42-.166 1.051-.361 2.221-.421 1.275-.045 1.65-.06 4.859-.06l.045.03zm0 3.678a6.162 6.162 0 100 12.324 6.162 6.162 0 100-12.324zM12 16c-2.21 0-4-1.79-4-4s1.79-4 4-4 4 1.79 4 4-1.79 4-4 4zm7.846-10.405a1.441 1.441 0 11-2.882 0 1.441 1.441 0 012.882 0z"/></svg>
                </a>
                <?php endif; ?>
                <?php $email = get_setting($settings, 'social_email'); if ($email) : ?>
                <a href="mailto:<?php echo e($email); ?>" aria-label="Email">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M1.5 8.67v8.58a3 3 0 003 3h15a3 3 0 003-3V8.67l-8.928 5.493a3 3 0 01-3.144 0L1.5 8.67z"/><path d="M22.5 6.908V6.75a3 3 0 00-3-3h-15a3 3 0 00-3 3v.158l9.714 5.978a1.5 1.5 0 001.572 0L22.5 6.908z"/></svg>
                </a>
                <?php endif; ?>
            </div>
        </header>

        <!-- ===== RIGHT CONTENT ===== -->
        <main class="content">

            <!-- ABOUT -->
            <section id="about" class="section reveal" data-section="about">
                <h2 class="section-heading">Tentang</h2>
                <div class="about-text">
                    <?php $aboutP1 = get_setting($settings, 'about_p1'); if ($aboutP1) : ?>
                        <p><?php echo e($aboutP1); ?></p>
                    <?php endif; ?>
                    <?php $aboutP2 = get_setting($settings, 'about_p2'); if ($aboutP2) : ?>
                        <p><?php echo nl2br(e($aboutP2)); ?></p>
                    <?php endif; ?>
                    <?php $aboutP3 = get_setting($settings, 'about_p3'); if ($aboutP3) : ?>
                        <p><em><?php echo e($aboutP3); ?></em></p>
                    <?php endif; ?>
                </div>
                <?php $aboutTags = tags_array($settings, 'about_tags'); if (!empty($aboutTags)) : ?>
                <div class="tags" style="margin-top: 1.5rem;">
                    <?php foreach ($aboutTags as $tag) : ?>
                        <span class="tag"><?php echo e($tag); ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

            <!-- SERVICES -->
            <section id="services" class="section reveal" data-section="services">
                <h2 class="section-heading">Layanan</h2>
                <div class="experience-list">
                    <?php for ($i = 1; $i <= 3; $i++) :
                        $sTitle = get_setting($settings, "service{$i}_title");
                        $sDesc  = get_setting($settings, "service{$i}_desc");
                        $sTags  = tags_array($settings, "service{$i}_tags");
                        if ($sTitle === '') continue;
                    ?>
                    <div class="experience-item">
                        <div class="experience-date">Layanan 0<?php echo $i; ?></div>
                        <div class="experience-details">
                            <h3><?php echo e($sTitle); ?></h3>
                            <p><?php echo e($sDesc); ?></p>
                            <?php if (!empty($sTags)) : ?>
                            <div class="tags">
                                <?php foreach ($sTags as $tag) : ?>
                                    <span class="tag"><?php echo e($tag); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
                <?php $resumeUrl = get_setting($settings, 'resume_url'); if ($resumeUrl && $resumeUrl !== '#') : ?>
                <div class="resume-link-wrapper">
                    <a href="<?php echo e($resumeUrl); ?>" class="resume-link" target="_blank" rel="noopener">
                        View Full Résumé <span class="arrow">↗</span>
                    </a>
                </div>
                <?php endif; ?>
            </section>

            <!-- PROJECTS -->
            <section id="projects" class="section reveal" data-section="projects">
                <h2 class="section-heading">Proyek</h2>

                <?php if (empty($projects)) : ?>
                    <div class="empty-state">
                        <p>Belum ada proyek. Masuk ke admin untuk menambahkan proyek pertama.</p>
                    </div>
                <?php else : ?>
                    <div class="project-list">
                        <?php foreach ($projects as $project) : ?>
                            <div class="project-card">
                                <div class="project-thumb">
                                    <?php if (!empty($project['image_url'])) : ?>
                                        <img src="<?php echo e($project['image_url']); ?>" alt="<?php echo e($project['title']); ?>" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%27120%27 height=%2772%27 viewBox=%270 0 120 72%27%3E%3Crect width=%27120%27 height=%2772%27 fill=%27%23112240%27/%3E%3Ctext x=%2760%27 y=%2744%27 text-anchor=%27middle%27 font-size=%2724%27 font-weight=%27700%27 font-family=%27sans-serif%27 fill=%27%2364ffda%27%3E<?php echo e(substr($project['title'], 0, 1)); ?><%3C/text%3E%3C/svg%3E'">
                                    <?php else : ?>
                                        <?php $initial = $project['title'] !== '' ? strtoupper(substr($project['title'], 0, 1)) : 'P'; ?>
                                        <div class="placeholder-img"><?php echo e($initial); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="project-info">
                                    <?php if (!empty($project['project_link'])) : ?>
                                        <a href="<?php echo e($project['project_link']); ?>" target="_blank" rel="noopener" class="project-title">
                                            <?php echo e($project['title']); ?> <span class="arrow">↗</span>
                                        </a>
                                    <?php else : ?>
                                        <span class="project-title"><?php echo e($project['title']); ?></span>
                                    <?php endif; ?>
                                    <p class="project-desc"><?php echo nl2br(e($project['description'])); ?></p>
                                    <?php if (!empty($project['category'])) : ?>
                                        <div class="tags">
                                            <span class="tag"><?php echo e($project['category']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- CONTACT -->
            <section id="contact" class="section reveal" data-section="contact">
                <h2 class="section-heading">Kontak</h2>
                <div class="contact-text">
                    <p><?php echo e(get_setting($settings, 'contact_text')); ?></p>
                </div>

                <?php if ($sent) : ?>
                    <div class="notice success">Terima kasih. Pesan kamu sudah terkirim.</div>
                <?php endif; ?>
                <?php if ($errorMessage !== '') : ?>
                    <div class="notice error"><?php echo e($errorMessage); ?></div>
                <?php endif; ?>

                <form class="contact-form" method="post" action="contact_submit.php">
                    <?php echo csrf_field(); ?>
                    <div style="position:absolute;left:-9999px" aria-hidden="true">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label for="name">Nama</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Pesan</label>
                        <textarea id="message" name="message" rows="5" required></textarea>
                    </div>
                    <button type="submit" class="btn-submit">Kirim Pesan</button>
                </form>
            </section>

            <!-- FOOTER -->
            <footer class="site-footer">
                <p><?php echo e(get_setting($settings, 'footer_text')); ?></p>
                <p><a href="admin/login.php">Masuk Admin</a></p>
            </footer>

        </main>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
