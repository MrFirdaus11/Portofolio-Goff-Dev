<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/partials/header.php';

$projectCount = 0;
$messageCount = 0;

$countProjects = $mysqli->query('SELECT COUNT(*) AS total FROM projects');
if ($countProjects) {
    $row = $countProjects->fetch_assoc();
    $projectCount = (int) $row['total'];
}

$countMessages = $mysqli->query('SELECT COUNT(*) AS total FROM contact_messages');
if ($countMessages) {
    $row = $countMessages->fetch_assoc();
    $messageCount = (int) $row['total'];
}

$recentProjects = $mysqli->query('SELECT id, title, created_at FROM projects ORDER BY created_at DESC LIMIT 5');
$recentMessages = $mysqli->query('SELECT id, name, email, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 5');

// Tren 6 bulan terakhir
$projectTrend = [];
$messageTrend = [];
$trendSql = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total, 'project' AS type FROM projects WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym\nUNION ALL\nSELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total, 'message' AS type FROM contact_messages WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym";
$trendStmt = $mysqli->prepare($trendSql);
if ($trendStmt && $trendStmt->execute()) {
    $trendRes = $trendStmt->get_result();
    if ($trendRes) {
        while ($row = $trendRes->fetch_assoc()) {
            if ($row['type'] === 'project') {
                $projectTrend[$row['ym']] = (int) $row['total'];
            } else {
                $messageTrend[$row['ym']] = (int) $row['total'];
            }
        }
    }
}

// susun urutan bulan
$labels = [];
$now = new DateTime('first day of this month');
for ($i = 5; $i >= 0; $i--) {
    $dt = (clone $now)->modify("-{$i} month");
    $labels[] = $dt->format('Y-m');
}
?>

<section class="admin-hero">
    <div>
        <h1>Selamat datang, <?php echo e($_SESSION['admin_username'] ?? 'Admin'); ?></h1>
        <p class="muted">Kelola konten portofolio dan pesan masuk di sini.</p>
    </div>
    <div class="stats">
        <div class="stat-card">
            <span class="stat-label">Total Proyek</span>
            <span class="stat-value"><?php echo e($projectCount); ?></span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Pesan Masuk</span>
            <span class="stat-value"><?php echo e($messageCount); ?></span>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Tren 6 Bulan</h2>
            <p class="muted">Jumlah proyek dan pesan per bulan.</p>
        </div>
    </div>
    <div class="trend-grid">
        <?php foreach ($labels as $label) : 
            $pVal = $projectTrend[$label] ?? 0;
            $mVal = $messageTrend[$label] ?? 0;
            $maxVal = max(1, $pVal, $mVal);
            ?>
            <div class="trend-col">
                <div class="trend-bars">
                    <div class="bar project" style="height: <?php echo 10 + ($pVal / $maxVal) * 70; ?>px" title="Proyek: <?php echo $pVal; ?>"></div>
                    <div class="bar message" style="height: <?php echo 10 + ($mVal / $maxVal) * 70; ?>px" title="Pesan: <?php echo $mVal; ?>"></div>
                </div>
                <span class="trend-label"><?php echo e(substr($label, 5)); ?>/<?php echo e(substr($label, 2, 2)); ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="split">
    <div class="panel">
        <h2>Proyek Terbaru</h2>
        <?php if ($recentProjects && $recentProjects->num_rows > 0) : ?>
            <ul class="list">
                <?php while ($project = $recentProjects->fetch_assoc()) : ?>
                    <li>
                        <span><?php echo e($project['title']); ?></span>
                        <a href="project_form.php?id=<?php echo e($project['id']); ?>">Edit</a>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else : ?>
            <p class="muted">Belum ada proyek. Tambahkan proyek pertama kamu.</p>
        <?php endif; ?>
    </div>
    <div class="panel">
        <h2>Pesan Terbaru</h2>
        <?php if ($recentMessages && $recentMessages->num_rows > 0) : ?>
            <ul class="list">
                <?php while ($message = $recentMessages->fetch_assoc()) : ?>
                    <li>
                        <span><?php echo e($message['name']); ?></span>
                        <a href="messages.php">Lihat</a>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else : ?>
            <p class="muted">Belum ada pesan masuk.</p>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
