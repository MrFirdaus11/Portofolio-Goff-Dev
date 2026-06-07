<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/functions.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$project = [
    'title' => '',
    'description' => '',
    'image_url' => '',
    'project_link' => '',
    'category' => '',
    'status' => 'published'
];
$errors = [];

if ($id > 0) {
    $stmt = $mysqli->prepare('SELECT title, description, image_url, project_link, category, status FROM projects WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->bind_result($title, $description, $imageUrl, $projectLink, $category, $status);
    if ($stmt->fetch()) {
        $project['title'] = $title;
        $project['description'] = $description;
        $project['image_url'] = $imageUrl;
        $project['project_link'] = $projectLink;
        $project['category'] = $category;
        $project['status'] = $status ?: 'published';
    } else {
        header('Location: projects.php');
        exit;
    }
}

if (is_post()) {
    if (!verify_csrf_token()) {
        csrf_die();
    }
    $project['title'] = trim($_POST['title'] ?? '');
    $project['description'] = trim($_POST['description'] ?? '');
    $project['image_url'] = trim($_POST['image_url'] ?? '');
    $project['project_link'] = trim($_POST['project_link'] ?? '');
    $project['category'] = trim($_POST['category'] ?? '');
    $project['status'] = $_POST['status'] === 'draft' ? 'draft' : 'published';

    if ($project['title'] === '' || $project['description'] === '') {
        $errors[] = 'Judul dan deskripsi wajib diisi.';
    }

    // Upload gambar opsional
    if (!empty($_FILES['image_file']['name'])) {
        $fileTmp = $_FILES['image_file']['tmp_name'];
        $fileName = basename($_FILES['image_file']['name']);
        $fileSize = $_FILES['image_file']['size'];
        $maxSize = 5 * 1024 * 1024; // 5 MB
        if ($fileSize > $maxSize) {
            $errors[] = 'Ukuran gambar maksimal 5 MB.';
        }
        $fileType = mime_content_type($fileTmp);
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($fileType, $allowed, true)) {
            $errors[] = 'Format gambar harus JPG, PNG, atau WEBP.';
        } else {
            $ext = pathinfo($fileName, PATHINFO_EXTENSION);
            $newName = uniqid('img_', true) . '.' . $ext;
            $uploadDir = dirname(__DIR__) . '/uploads';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $destPath = $uploadDir . '/' . $newName;
            if (move_uploaded_file($fileTmp, $destPath)) {
                $project['image_url'] = 'uploads/' . $newName;
            } else {
                $errors[] = 'Gagal upload gambar.';
            }
        }
    }

    if (empty($errors)) {
        if ($id > 0) {
            $stmt = $mysqli->prepare('UPDATE projects SET title = ?, description = ?, image_url = ?, project_link = ?, category = ?, status = ? WHERE id = ?');
            $stmt->bind_param('ssssssi', $project['title'], $project['description'], $project['image_url'], $project['project_link'], $project['category'], $project['status'], $id);
        } else {
            $stmt = $mysqli->prepare('INSERT INTO projects (title, description, image_url, project_link, category, status) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssss', $project['title'], $project['description'], $project['image_url'], $project['project_link'], $project['category'], $project['status']);
        }

        if ($stmt->execute()) {
            $action = $id > 0 ? 'project_updated' : 'project_created';
            log_activity($mysqli, $_SESSION['admin_id'], $action, $project['title']);
            header('Location: projects.php?status=saved');
            exit;
        }
        $errors[] = 'Gagal menyimpan proyek.';
    }
}

$pageTitle = $id > 0 ? 'Edit Proyek' : 'Tambah Proyek';
require_once __DIR__ . '/partials/header.php';
?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h1><?php echo e($pageTitle); ?></h1>
            <p class="muted">Lengkapi detail proyek yang akan tampil di website.</p>
        </div>
        <a class="btn ghost" href="projects.php">Kembali</a>
    </div>

    <?php if (!empty($errors)) : ?>
        <div class="notice error">
            <?php foreach ($errors as $error) : ?>
                <p><?php echo e($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" class="form-stack" enctype="multipart/form-data">
        <label>
            Judul Proyek
            <input type="text" name="title" value="<?php echo e($project['title']); ?>" required>
        </label>
        <label>
            Deskripsi
            <textarea name="description" rows="6" required><?php echo e($project['description']); ?></textarea>
        </label>
        <label>
            URL Gambar (opsional)
            <input type="url" name="image_url" value="<?php echo e($project['image_url']); ?>">
        </label>
        <label>
            Upload Gambar (opsional)
            <input type="file" name="image_file" accept="image/*">
        </label>
        <label>
            Link Proyek (opsional)
            <input type="url" name="project_link" value="<?php echo e($project['project_link']); ?>">
        </label>
        <label>
            Kategori
            <input type="text" name="category" value="<?php echo e($project['category']); ?>">
        </label>
        <label>
            Status
            <select name="status">
                <option value="published" <?php echo $project['status'] === 'published' ? 'selected' : ''; ?>>Publish</option>
                <option value="draft" <?php echo $project['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
            </select>
        </label>
        <?php echo csrf_field(); ?>
        <button type="submit" class="btn primary">Simpan</button>
    </form>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
