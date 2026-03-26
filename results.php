<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = db();
$where = [];
$params = [];
$type = $_GET['type'] ?? '';
$q = trim($_GET['q'] ?? '');

if (in_array($type, ['bad', 'junk'], true)) {
    $where[] = 'category = ?';
    $params[] = $type;
}
if ($q !== '') {
    $where[] = 'email LIKE ?';
    $params[] = '%' . $q . '%';
}

$sql = 'SELECT er.*, uf.original_file_name FROM email_results er JOIN uploaded_files uf ON uf.id = er.uploaded_file_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY er.id DESC LIMIT 1000';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Collected Results</h1>
        <p class="text-muted mb-0">All bad and junk emails stored from MillionVerifier reports.</p>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="type" class="form-select">
                    <option value="">All</option>
                    <option value="bad" <?= $type === 'bad' ? 'selected' : '' ?>>Bad</option>
                    <option value="junk" <?= $type === 'junk' ? 'selected' : '' ?>>Junk</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Search Email</label>
                <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Search by email">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button class="btn btn-primary w-100">Filter</button>
                <a href="results.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Email</th><th>Result</th><th>Category</th><th>Source File</th><th>Free</th><th>Role</th><th>Created</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-muted py-5">No results found.</td></tr>
            <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['email']) ?></td>
                    <td><?= e($row['mv_result']) ?></td>
                    <td><span class="badge <?= $row['category'] === 'bad' ? 'text-bg-danger' : 'text-bg-warning' ?>"><?= e($row['category']) ?></span></td>
                    <td><?= e($row['original_file_name']) ?></td>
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
