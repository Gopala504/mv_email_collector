<?php
require_once __DIR__ . '/includes/functions.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM uploaded_files WHERE id = ?');
$stmt->execute([$id]);
$file = $stmt->fetch();
if (!$file) {
    set_flash('danger', 'File not found.');
    redirect('files.php');
}

$resultsStmt = $pdo->prepare('SELECT * FROM email_results WHERE uploaded_file_id = ? ORDER BY id DESC LIMIT 200');
$resultsStmt->execute([$id]);
$results = $resultsStmt->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">File Details</h1>
        <p class="text-muted mb-0"><?= e($file['original_file_name']) ?></p>
    </div>
    <a href="files.php?sync=<?= (int)$file['id'] ?>" class="btn btn-primary">Sync Now</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">Status</div><div class="h4 mb-0"><?= e($file['mv_status']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">MV File ID</div><div class="h4 mb-0"><?= e($file['mv_file_id']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">Imported At</div><div class="h6 mb-0"><?= e(format_dt($file['results_imported_at'])) ?></div></div></div></div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><strong>Counts</strong></div>
    <div class="card-body row g-3">
        <div class="col-md-2">ok<br><strong><?= (int)$file['ok_count'] ?></strong></div>
        <div class="col-md-2">catch_all<br><strong><?= (int)$file['catch_all_count'] ?></strong></div>
        <div class="col-md-2">unknown<br><strong><?= (int)$file['unknown_count'] ?></strong></div>
        <div class="col-md-2">invalid<br><strong><?= (int)$file['invalid_count'] ?></strong></div>
        <div class="col-md-2">disposable<br><strong><?= (int)$file['disposable_count'] ?></strong></div>
        <div class="col-md-2">verified<br><strong><?= (int)$file['verified_count'] ?></strong></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white"><strong>Stored Bad / Junk Emails</strong></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Email</th><th>Result</th><th>Category</th><th>Free</th><th>Role</th><th>Added</th></tr></thead>
            <tbody>
            <?php if (!$results): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No stored records yet.</td></tr>
            <?php else: foreach ($results as $row): ?>
                <tr>
                    <td><?= e($row['email']) ?></td>
                    <td><?= e($row['mv_result']) ?></td>
                    <td><span class="badge <?= $row['category'] === 'bad' ? 'text-bg-danger' : 'text-bg-warning' ?>"><?= e($row['category']) ?></span></td>
                    <td><?= $row['is_free'] ? 'Yes' : 'No' ?></td>
                    <td><?= $row['is_role'] ? 'Yes' : 'No' ?></td>
                    <td><?= e(format_dt($row['created_at'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
