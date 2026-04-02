<?php
$pageTitle = 'Pesan';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/partials/header.php';

$messages = [];
$result = $mysqli->query('SELECT id, name, email, message, created_at FROM contact_messages ORDER BY created_at DESC');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
}
?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h1>Pesan Masuk</h1>
            <p class="muted">Daftar pesan dari form kontak.</p>
        </div>
        <a class="btn ghost" href="messages_export.php">Export CSV</a>
    </div>

    <?php if (empty($messages)) : ?>
        <p class="muted">Belum ada pesan masuk.</p>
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
                    <a class="text-link" href="mailto:<?php echo e($message['email']); ?>">Balas Email</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
