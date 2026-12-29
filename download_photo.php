<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/delivery_logger.php';

function failDownload(int $statusCode, string $message): void
{
    http_response_code($statusCode);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

$sessionCode = strtolower(trim((string)($_GET['session'] ?? '')));
if (!preg_match('/\A[a-f0-9]{32}\z/', $sessionCode)) {
    failDownload(400, 'Kode sesi foto tidak valid.');
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    failDownload(500, 'Koneksi database tidak tersedia.');
}

$activityId = null;
$fileHandle = null;

try {
    $stmt = $pdo->prepare("
        SELECT session_code, photo_path
        FROM photo_sessions
        WHERE session_code = :session_code
        LIMIT 1
    ");
    $stmt->execute([':session_code' => $sessionCode]);
    $photo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$photo) {
        failDownload(404, 'Data hasil foto tidak ditemukan.');
    }

    $fileName = $sessionCode . '.png';
    $expectedRelativePath = 'storage/photos/' . $fileName;
    if (($photo['photo_path'] ?? '') !== $expectedRelativePath) {
        failDownload(404, 'Lokasi file foto tidak valid.');
    }

    $absolutePath = __DIR__ . DIRECTORY_SEPARATOR . 'storage'
        . DIRECTORY_SEPARATOR . 'photos' . DIRECTORY_SEPARATOR . $fileName;

    if (!is_file($absolutePath) || !is_readable($absolutePath)) {
        failDownload(404, 'File foto tidak ditemukan di server.');
    }

    $fileSize = filesize($absolutePath);
    $fileHandle = fopen($absolutePath, 'rb');
    if ($fileHandle === false) {
        failDownload(500, 'File foto tidak dapat dibuka.');
    }

    // Record the attempt before streaming the file.
    $activityId = createDeliveryActivity(
        $pdo,
        $sessionCode,
        'download',
        null,
        'pending',
        'Download sedang diproses.'
    );

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: image/png');
    header('Content-Disposition: attachment; filename="the-photo-room-' . $sessionCode . '.png"');
    header('Content-Length: ' . $fileSize);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');

    $bytesRead = fpassthru($fileHandle);
    fclose($fileHandle);
    $fileHandle = null;

    $downloadSucceeded = ($bytesRead !== false && $bytesRead === $fileSize);
    $finalStatus = $downloadSucceeded ? 'success' : 'failed';
    $details = $downloadSucceeded
        ? 'File PNG berhasil disajikan untuk diunduh.'
        : 'Proses penyajian file tidak selesai sepenuhnya.';

    updateDeliveryActivity($pdo, $activityId, $finalStatus, $details);
    syncDeliveryActivityToSpreadsheet($pdo, $activityId);
    exit;

} catch (Throwable $error) {
    if (is_resource($fileHandle)) {
        fclose($fileHandle);
    }

    error_log('download_photo.php error: ' . $error->getMessage());

    if ($activityId !== null) {
        try {
            updateDeliveryActivity($pdo, $activityId, 'failed', 'Terjadi kesalahan saat menyiapkan download.');
            syncDeliveryActivityToSpreadsheet($pdo, $activityId);
        } catch (Throwable $logError) {
            error_log('Unable to finalize download activity log: ' . $logError->getMessage());
        }
    }

    if (!headers_sent()) {
        failDownload(500, 'Terjadi kesalahan saat mengunduh foto.');
    }
    exit;
}
