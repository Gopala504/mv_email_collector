<?php
require_once __DIR__ . '/db.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = compact('type', 'message');
}

function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function allowed_upload_extension(string $filename): string
{
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

function allowed_upload_extensions(): array
{
    return ['csv', 'txt', 'xls', 'xlsx'];
}

function normalize_mv_status(string $status): string
{
    return strtolower(trim($status));
}

function map_status_category(string $status): string
{
    $config = app_config()['millionverifier'];
    $status = normalize_mv_status($status);

    if (in_array($status, $config['bad_statuses'], true)) {
        return 'bad';
    }
    if (in_array($status, $config['junk_statuses'], true)) {
        return 'junk';
    }
    return 'other';
}

function format_dt(?string $value): string
{
    if (!$value) {
        return '-';
    }
    return date('d M Y, h:i A', strtotime($value));
}

function mv_api_request(string $method, string $endpoint, array $query = [], array $postFields = [], bool $returnRaw = false)
{
    $config = app_config()['millionverifier'];
    $query = array_merge(['key' => $config['api_key']], $query);
    $url = rtrim($config['bulk_base_url'], '/') . '/' . ltrim($endpoint, '/') . '?' . http_build_query($query);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
    ]);

    if (!empty($postFields)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false || $error) {
        throw new RuntimeException('MillionVerifier request failed: ' . $error);
    }

    if ($returnRaw) {
        return ['body' => $response, 'http_code' => $httpCode];
    }

    $decoded = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('Invalid JSON received from MillionVerifier.');
    }

    if (isset($decoded['error']) && $decoded['error'] !== '') {
        throw new RuntimeException('MillionVerifier API error: ' . $decoded['error']);
    }

    return $decoded;
}

function upload_file_to_millionverifier(string $fullPath): array
{
    return mv_api_request('POST', 'upload', [], [
        'file_contents' => new CURLFile($fullPath),
    ]);
}

function fetch_file_info(string $fileId): array
{
    return mv_api_request('GET', 'fileinfo', ['file_id' => $fileId]);
}

function download_filtered_report(string $fileId): string
{
    $statuses = app_config()['millionverifier']['custom_download_statuses'];
    $raw = mv_api_request(
        'GET',
        'download',
        [
            'file_id' => $fileId,
            'filter' => 'custom',
            'statuses' => $statuses,
        ],
        [],
        true
    );

    $body = $raw['body'];
    $json = json_decode($body, true);
    if (is_array($json) && isset($json['error'])) {
        throw new RuntimeException('MillionVerifier download error: ' . $json['error']);
    }

    return $body;
}

function ensure_directories(): void
{
    $paths = app_config()['paths'];
    foreach ($paths as $path) {
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }
    }
}

function parse_csv_rows(string $csvPath): array
{
    $rows = [];
    if (!file_exists($csvPath)) {
        return $rows;
    }

    $handle = fopen($csvPath, 'r');
    if (!$handle) {
        return $rows;
    }

    $headers = fgetcsv($handle);
    if (!$headers) {
        fclose($handle);
        return $rows;
    }

    $headers = array_map(static fn($h) => strtolower(trim((string)$h)), $headers);

    while (($data = fgetcsv($handle)) !== false) {
        if (count(array_filter($data, static fn($v) => $v !== null && $v !== '')) === 0) {
            continue;
        }
        $row = [];
        foreach ($headers as $index => $header) {
            $row[$header] = $data[$index] ?? null;
        }
        $rows[] = $row;
    }

    fclose($handle);
    return $rows;
}

function sync_uploaded_file(int $localFileId): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM uploaded_files WHERE id = ?');
    $stmt->execute([$localFileId]);
    $file = $stmt->fetch();

    if (!$file) {
        throw new RuntimeException('File record not found.');
    }

    $info = fetch_file_info($file['mv_file_id']);

    $update = $pdo->prepare('UPDATE uploaded_files SET mv_status = ?, mv_percent = ?, ok_count = ?, catch_all_count = ?, unknown_count = ?, invalid_count = ?, disposable_count = ?, verified_count = ?, unverified_count = ?, error_message = ?, processed_at = CASE WHEN ? = "finished" THEN NOW() ELSE processed_at END, updated_at = NOW() WHERE id = ?');
    $update->execute([
        $info['status'] ?? $file['mv_status'],
        (int)($info['percent'] ?? 0),
        (int)($info['ok'] ?? 0),
        (int)($info['catch_all'] ?? 0),
        (int)($info['unknown'] ?? 0),
        (int)($info['invalid'] ?? 0),
        (int)($info['disposable'] ?? 0),
        (int)($info['verified'] ?? 0),
        (int)($info['unverified'] ?? 0),
        $info['error'] ?? '',
        $info['status'] ?? '',
        $localFileId,
    ]);

    $storedCount = 0;
    if (($info['status'] ?? '') === 'finished' && empty($file['results_imported_at'])) {
        $reportBody = download_filtered_report($file['mv_file_id']);
        $downloadPath = app_config()['paths']['downloads'] . '/mv_report_' . $file['mv_file_id'] . '_' . time() . '.csv';
        file_put_contents($downloadPath, $reportBody);

        $rows = parse_csv_rows($downloadPath);
        $insert = $pdo->prepare('INSERT INTO email_results (uploaded_file_id, email, mv_result, category, is_free, is_role, raw_row_json) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE mv_result = VALUES(mv_result), category = VALUES(category), is_free = VALUES(is_free), is_role = VALUES(is_role), raw_row_json = VALUES(raw_row_json), updated_at = NOW()');

        foreach ($rows as $row) {
            $email = $row['email'] ?? $row['emails'] ?? $row['e-mail'] ?? null;
            $status = $row['result'] ?? $row['status'] ?? $row['quality'] ?? null;
            if (!$email || !$status) {
                continue;
            }
            $insert->execute([
                $localFileId,
                trim($email),
                normalize_mv_status($status),
                map_status_category((string)$status),
                isset($row['free']) ? (int) filter_var($row['free'], FILTER_VALIDATE_BOOLEAN) : 0,
                isset($row['role']) ? (int) filter_var($row['role'], FILTER_VALIDATE_BOOLEAN) : 0,
                json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ]);
            $storedCount++;
        }

        $pdo->prepare('UPDATE uploaded_files SET download_report_path = ?, results_imported_at = NOW(), updated_at = NOW() WHERE id = ?')->execute([$downloadPath, $localFileId]);
    }

    return ['info' => $info, 'stored_count' => $storedCount];
}

function dashboard_counts(): array
{
    $pdo = db();
    return [
        'files' => (int)$pdo->query('SELECT COUNT(*) FROM uploaded_files')->fetchColumn(),
        'pending' => (int)$pdo->query("SELECT COUNT(*) FROM uploaded_files WHERE mv_status IN ('in_progress','in_queue_to_start','paused')")->fetchColumn(),
        'bad' => (int)$pdo->query("SELECT COUNT(*) FROM email_results WHERE category = 'bad'")->fetchColumn(),
        'junk' => (int)$pdo->query("SELECT COUNT(*) FROM email_results WHERE category = 'junk'")->fetchColumn(),
    ];
}
