<?php
$pageTitle = 'Pesan';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/partials/header.php';

$flash = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];
$types = '';

if ($search !== '') {
    $where = 'WHERE (name LIKE ? OR email LIKE ? OR message LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
    $types = 'sss';
}

$countSql = "SELECT COUNT(*) AS total FROM contact_messages $where";
$countStmt = $mysqli->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$total = (int) ($countResult['total'] ?? 0);
$totalPages = max(1, (int) ceil($total / $perPage));

$sql = "SELECT id, name, email, message, created_at FROM contact_messages $where ORDER BY created_at DESC LIMIT ? OFFSET ?";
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
$messages = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h1>Pesan Masuk</h1>
            <p class="muted">Daftar pesan dari form kontak.</p>
        </div>
        <a class="btn ghost" href="messages_export.php">Export CSV</a>
    </div>

    <?php if ($flash === 'deleted') : ?>
        <div class="notice success">Pesan berhasil dihapus.</div>
    <?php endif; ?>

    <form class="table-filters" method="get">
        <input type="text" name="q" placeholder="Cari nama, email, atau pesan..." value="<?php echo e($search); ?>">
        <button class="btn ghost" type="submit">Cari</button>
        <?php if ($search !== '') : ?>
            <a class="btn ghost" href="messages.php">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($messages)) : ?>
        <p class="muted"><?php echo $search !== '' ? 'Pesan tidak ditemukan.' : 'Belum ada pesan masuk.'; ?></p>
    <?php else : ?>
        <div class="messages">
            <?php foreach ($messages as $message) : ?>
                <article class="message-card">
                    <div class="message-head">
                        <div>
                            <h3><?php echo e($message['name']); ?></h3>
                            <p class="muted"><?php echo e($message['email']); ?></p>
                        </div>
                        <span class="muted"><?php echo e($message['created_at']); ?></span>
                    </div>
                    <p><?php echo nl2br(e($message['message'])); ?></p>
                    <div style="display:flex;gap:1rem;margin-top:0.5rem">
                        <a class="text-link" href="mailto:<?php echo e($message['email']); ?>">Balas Email</a>
                        <form method="post" action="messages_delete.php" onsubmit="return confirm('Hapus pesan ini?');">
                            <input type="hidden" name="id" value="<?php echo e($message['id']); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo e(generate_csrf_token()); ?>">
                            <button type="submit" class="btn danger" style="padding:0.35rem 0.9rem;font-size:0.8rem">Hapus</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($totalPages > 1) : ?>
            <div class="pagination" style="margin-top:1.5rem">
                <?php for ($p = 1; $p <= $totalPages; $p++) : ?>
                    <a class="<?php echo $p === $page ? 'active' : ''; ?>" href="?page=<?php echo $p; ?>&q=<?php echo urlencode($search); ?>"><?php echo $p; ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
