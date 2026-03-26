<?php
require_once __DIR__ . '/includes/functions.php';
ensure_directories();

if (isset($_GET['sync'])) {
    try {
        $id = (int)$_GET['sync'];
        $result = sync_uploaded_file($id);
        $message = 'Sync completed. Current status: ' . ($result['info']['status'] ?? 'unknown');
        if ($result['stored_count'] > 0) {
            $message .= '. Stored ' . $result['stored_count'] . ' emails.';
        }
        set_flash('success', $message);
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect('files.php');
}

$files = db()->query('SELECT * FROM uploaded_files ORDER BY id DESC')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Uploaded Files</h1>
        <p class="text-muted mb-0">Sync a file after MillionVerifier finishes processing it.</p>
    </div>
    <a href="upload.php" class="btn btn-primary">New Upload</a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>File</th>
                    <th>MV File ID</th>
                    <th>Status</th>
                    <th>Progress</th>
                    <th>Counts</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$files): ?>
                <tr><td colspan="7" class="text-center py-5 text-muted">No uploaded files found.</td></tr>
            <?php else: foreach ($files as $file): ?>
                <tr>
                    <td><?= (int)$file['id'] ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($file['original_file_name']) ?></div>
                        <small class="text-muted">Uploaded: <?= e(format_dt($file['created_at'])) ?></small>
                    </td>
                    <td><?= e($file['mv_file_id']) ?></td>
                    <td><span class="badge text-bg-secondary"><?= e($file['mv_status']) ?></span></td>
                    <td style="min-width:180px;">
                        <div class="progress" role="progressbar" aria-valuenow="<?= (int)$file['mv_percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: <?= (int)$file['mv_percent'] ?>%;"><?= (int)$file['mv_percent'] ?>%</div>
                        </div>
                    </td>
                    <td>
                        <small>
                            ok: <?= (int)$file['ok_count'] ?> | catch_all: <?= (int)$file['catch_all_count'] ?><br>
                            unknown: <?= (int)$file['unknown_count'] ?> | invalid: <?= (int)$file['invalid_count'] ?><br>
                            disposable: <?= (int)$file['disposable_count'] ?>
                        </small>
                    </td>
                    <td>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="files.php?sync=<?= (int)$file['id'] ?>" class="btn btn-sm btn-outline-primary">Sync</a>
                            <a href="file_details.php?id=<?= (int)$file['id'] ?>" class="btn btn-sm btn-outline-dark">View</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
