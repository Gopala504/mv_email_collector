<?php
require_once __DIR__ . '/includes/functions.php';
ensure_directories();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['data_file'])) {
    try {
        if ($_FILES['data_file']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('File upload failed.');
        }

        $originalName = $_FILES['data_file']['name'];
        $extension = allowed_upload_extension($originalName);
        if (!in_array($extension, allowed_upload_extensions(), true)) {
            throw new RuntimeException('Allowed files: csv, txt, xls, xlsx');
        }

        $storedName = uniqid('upload_', true) . '.' . $extension;
        $destination = app_config()['paths']['uploads'] . '/' . $storedName;
        if (!move_uploaded_file($_FILES['data_file']['tmp_name'], $destination)) {
            throw new RuntimeException('Unable to save uploaded file.');
        }

        $apiResult = upload_file_to_millionverifier($destination);

        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO uploaded_files (original_file_name, stored_file_name, local_file_path, mv_file_id, mv_status, mv_percent, unique_emails, total_rows, verified_count, unverified_count, ok_count, catch_all_count, unknown_count, invalid_count, disposable_count, error_message) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $originalName,
            $storedName,
            $destination,
            $apiResult['file_id'] ?? null,
            $apiResult['status'] ?? 'in_progress',
            (int)($apiResult['percent'] ?? 0),
            (int)($apiResult['unique_emails'] ?? 0),
            (int)($apiResult['total_rows'] ?? 0),
            (int)($apiResult['verified'] ?? 0),
            (int)($apiResult['unverified'] ?? 0),
            (int)($apiResult['ok'] ?? 0),
            (int)($apiResult['catch_all'] ?? 0),
            (int)($apiResult['unknown'] ?? 0),
            (int)($apiResult['invalid'] ?? 0),
            (int)($apiResult['disposable'] ?? 0),
            $apiResult['error'] ?? '',
        ]);

        set_flash('success', 'File uploaded to MillionVerifier successfully. Now click Sync on Files page after processing completes.');
        redirect('files.php');
    } catch (Throwable $e) {
        set_flash('danger', $e->getMessage());
        redirect('upload.php');
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3">Upload Email File</h1>
                <p class="text-muted">This uploads your file to MillionVerifier Bulk API. Later you can sync bad and junk emails into your database.</p>
                <form method="post" enctype="multipart/form-data" class="mt-4">
                    <div class="mb-3">
                        <label class="form-label">Select File</label>
                        <input type="file" name="data_file" class="form-control" accept=".csv,.txt,.xls,.xlsx" required>
                    </div>
                    <div class="alert alert-light border">
                        <strong>Bad:</strong> invalid, disposable<br>
                        <strong>Junk:</strong> catch_all, unknown
                    </div>
                    <button type="submit" class="btn btn-primary">Upload to MillionVerifier</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
