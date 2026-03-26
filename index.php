<?php
require_once __DIR__ . '/includes/functions.php';
ensure_directories();
$counts = dashboard_counts();
$pdo = db();
$recentFiles = $pdo->query('SELECT * FROM uploaded_files ORDER BY id DESC LIMIT 5')->fetchAll();
$recentResults = $pdo->query('SELECT er.*, uf.original_file_name FROM email_results er JOIN uploaded_files uf ON uf.id = er.uploaded_file_id ORDER BY er.id DESC LIMIT 10')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Dashboard</h1>
        <p class="text-muted mb-0">Upload files to MillionVerifier and automatically collect bad/junk emails into MySQL.</p>
    </div>
    <a href="upload.php" class="btn btn-primary">Upload New File</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card card-stat shadow-sm"><div class="card-body"><div class="text-muted">Total Files</div><div class="display-6 fw-bold"><?= $counts['files'] ?></div></div></div></div>
    <div class="col-md-3"><div class="card card-stat shadow-sm"><div class="card-body"><div class="text-muted">Pending Files</div><div class="display-6 fw-bold"><?= $counts['pending'] ?></div></div></div></div>
    <div class="col-md-3"><div class="card card-stat shadow-sm"><div class="card-body"><div class="text-muted">Bad Emails</div><div class="display-6 fw-bold text-danger"><?= $counts['bad'] ?></div></div></div></div>
    <div class="col-md-3"><div class="card card-stat shadow-sm"><div class="card-body"><div class="text-muted">Junk Emails</div><div class="display-6 fw-bold text-warning"><?= $counts['junk'] ?></div></div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Recent Files</strong></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>ID</th><th>File</th><th>Status</th><th>Processed</th></tr></thead>
                    <tbody>
                    <?php if (!$recentFiles): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No files uploaded yet.</td></tr>
                    <?php else: foreach ($recentFiles as $file): ?>
                        <tr>
                            <td><?= (int)$file['id'] ?></td>
                            <td><a href="file_details.php?id=<?= (int)$file['id'] ?>"><?= e($file['original_file_name']) ?></a></td>
                            <td><span class="badge text-bg-secondary"><?= e($file['mv_status']) ?></span></td>
                            <td><?= e(format_dt($file['processed_at'])) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Latest Collected Results</strong></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Email</th><th>Result</th><th>Category</th></tr></thead>
                    <tbody>
                    <?php if (!$recentResults): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">No results stored yet.</td></tr>
                    <?php else: foreach ($recentResults as $row): ?>
                        <tr>
                            <td><?= e($row['email']) ?></td>
                            <td><?= e($row['mv_result']) ?></td>
                            <td><span class="badge <?= $row['category'] === 'bad' ? 'text-bg-danger' : 'text-bg-warning' ?>"><?= e($row['category']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
