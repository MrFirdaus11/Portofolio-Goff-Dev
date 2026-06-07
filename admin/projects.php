<?php
$pageTitle = 'Proyek';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$flash = $_GET['status'] ?? '';
$filterStatus = $_GET['filter_status'] ?? 'all';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
$types = '';

if ($filterStatus === 'draft') {
    $where[] = "status = 'draft'";
} elseif ($filterStatus === 'published') {
    $where[] = "status = 'published'";
}

if ($search !== '') {
    $where[] = 'title LIKE ?';
    $params[] = '%' . $search . '%';
    $types .= 's';
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

// count total
$countSql = "SELECT COUNT(*) AS total FROM projects $whereSql";
$countStmt = $mysqli->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$total = (int) ($countResult['total'] ?? 0);
$totalPages = max(1, (int) ceil($total / $perPage));

$sql = "SELECT id, title, project_link, created_at, status, category FROM projects $whereSql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $mysqli->prepare($sql);
if (!empty($params)) {
    $typesWithLimit = $types . 'ii';
    $paramsWithLimit = array_merge($params, [$perPage, $offset]);
    $stmt->bind_param($typesWithLimit, ...$paramsWithLimit);
} else {
    $stmt->bind_param('ii', $perPage, $offset);
}
$stmt->execute();
$result = $stmt->get_result();
$projects = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

require_once __DIR__ . '/partials/header.php';
?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h1>Daftar Proyek</h1>
            <p class="muted">Tambah dan edit proyek portofolio kamu.</p>
        </div>
        <a class="btn primary" href="project_form.php">Tambah Proyek</a>
    </div>

    <?php if ($flash === 'saved') : ?>
        <div class="notice success">Proyek berhasil disimpan.</div>
    <?php elseif ($flash === 'deleted') : ?>
        <div class="notice success">Proyek berhasil dihapus.</div>
    <?php endif; ?>

    <form class="table-filters" method="get">
        <input type="text" name="q" placeholder="Cari judul..." value="<?php echo e($search); ?>">
        <select name="filter_status">
            <option value="all" <?php echo $filterStatus === 'all' ? 'selected' : ''; ?>>Semua status</option>
            <option value="published" <?php echo $filterStatus === 'published' ? 'selected' : ''; ?>>Publish</option>
            <option value="draft" <?php echo $filterStatus === 'draft' ? 'selected' : ''; ?>>Draft</option>
        </select>
        <button class="btn ghost" type="submit">Filter</button>
    </form>

    <?php if (empty($projects)) : ?>
        <p class="muted">Belum ada proyek. Klik tombol tambah untuk mulai.</p>
    <?php else : ?>
        <div class="table">
            <div class="table-row table-head">
                <span>Judul</span>
                <span>Kategori</span>
                <span>Link</span>
                <span>Status</span>
                <span>Aksi</span>
            </div>
            <?php foreach ($projects as $project) : ?>
                <div class="table-row">
                    <span><?php echo e($project['title']); ?></span>
                    <span>
                        <?php echo $project['category'] !== '' ? e($project['category']) : '<span class="muted">-</span>'; ?>
                    </span>
                    <span>
                        <?php if (!empty($project['project_link'])) : ?>
                            <a href="<?php echo e($project['project_link']); ?>" target="_blank" rel="noopener">Lihat</a>
                        <?php else : ?>
                            <span class="muted">-</span>
                        <?php endif; ?>
                    </span>
                    <span>
                        <?php echo $project['status'] === 'draft' ? 'Draft' : 'Publish'; ?>
                    </span>
                    <span class="table-actions">
                        <a class="btn ghost" href="project_form.php?id=<?php echo e($project['id']); ?>">Edit</a>
                        <form method="post" action="project_delete.php" onsubmit="return confirm('Hapus proyek ini?');">
                            <input type="hidden" name="id" value="<?php echo e($project['id']); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo e(generate_csrf_token()); ?>">
                            <button type="submit" class="btn danger">Hapus</button>
                        </form>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($totalPages > 1) : ?>
            <div class="pagination">
                <?php for ($p = 1; $p <= $totalPages; $p++) : ?>
                    <a class="<?php echo $p === $page ? 'active' : ''; ?>" href="?page=<?php echo $p; ?>&filter_status=<?php echo e($filterStatus); ?>&q=<?php echo urlencode($search); ?>"><?php echo $p; ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
