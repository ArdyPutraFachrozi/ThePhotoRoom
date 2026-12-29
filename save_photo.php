<?php
session_start();

/*
|--------------------------------------------------------------------------
| SAVE PHOTO API — THE PHOTO ROOM
|--------------------------------------------------------------------------
| Receives a PNG Data URL from editor.php, stores it in storage/photos,
| and records metadata in the photo_sessions table.
*/

header('Content-Type: application/json; charset=utf-8');

// Prevent PHP notices/warnings from corrupting the JSON response.
ini_set('display_errors', '0');
error_reporting(E_ALL);

function jsonResponse(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Log PHP warnings instead of printing HTML into the fetch() response.
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    error_log("save_photo.php warning: {$message} in {$file}:{$line}");
    return true;
});

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(405, [
            'success' => false,
            'message' => 'Method not allowed.'
        ]);
    }

    // Only a completed demo payment may save a photostrip.
    if (
        !isset($_SESSION['transaction']) ||
        ($_SESSION['transaction']['status'] ?? '') !== 'PAID'
    ) {
        jsonResponse(403, [
            'success' => false,
            'message' => 'Transaksi belum berstatus PAID. Silakan selesaikan pembayaran terlebih dahulu.'
        ]);
    }

    // Connect to the photobooth database.
    require_once __DIR__ . '/config/database.php';

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Koneksi database PDO tidak tersedia.');
    }

    // Read JSON request body.
    $rawInput = file_get_contents('php://input');

    if ($rawInput === false || $rawInput === '') {
        jsonResponse(400, [
            'success' => false,
            'message' => 'Data request kosong.'
        ]);
    }

    $data = json_decode($rawInput, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        jsonResponse(400, [
            'success' => false,
            'message' => 'Format JSON tidak valid.'
        ]);
    }

    // Check that an image data URL was sent.
    $imageDataUrl = $data['image'] ?? '';

    if (
        !is_string($imageDataUrl) ||
        !preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=\r\n]+)$/', $imageDataUrl, $matches)
    ) {
        jsonResponse(400, [
            'success' => false,
            'message' => 'Data foto tidak valid. Pastikan Canvas menghasilkan PNG.'
        ]);
    }

    $base64Data = preg_replace('/\s+/', '', $matches[1]);
    $imageBinary = base64_decode($base64Data, true);

    if ($imageBinary === false || $imageBinary === '') {
        jsonResponse(400, [
            'success' => false,
            'message' => 'Gagal membaca data PNG.'
        ]);
    }

    // Limit decoded image size to 20 MB.
    if (strlen($imageBinary) > 20 * 1024 * 1024) {
        jsonResponse(413, [
            'success' => false,
            'message' => 'Ukuran foto terlalu besar. Maksimal 20 MB.'
        ]);
    }

    // Validate the actual image format, not just the Data URL prefix.
    $imageInfo = getimagesizefromstring($imageBinary);

    if (
        $imageInfo === false ||
        ($imageInfo['mime'] ?? '') !== 'image/png'
    ) {
        jsonResponse(400, [
            'success' => false,
            'message' => 'File yang dikirim bukan PNG yang valid.'
        ]);
    }

    // Read transaction metadata.
    $transaction = $_SESSION['transaction'];

    /*
     * payment.php stores the display name in "name".
     * "package_name" is also stored for consistency with the database API.
     * The fallbacks support older sessions created before this update.
     */
    $packageName = $transaction['package_name']
        ?? $transaction['name']
        ?? null;

    if (!$packageName) {
        $packageKey = $transaction['package'] ?? '';

        $packageNames = [
            'classic' => 'Classic Strip',
            'signature' => 'Signature Strip'
        ];

        $packageName = $packageNames[$packageKey] ?? 'Unknown';
    }

    $frameCount = (int) ($transaction['frames'] ?? 0);

    if (!in_array($frameCount, [4, 6], true)) {
        jsonResponse(400, [
            'success' => false,
            'message' => 'Jumlah frame pada transaksi tidak valid.'
        ]);
    }

    // Read editor selections. These names match editor.php payload keys.
    $filterName = (string) ($data['filter'] ?? 'original');
    $templateName = (string) ($data['template'] ?? 'classic');
    $frameColor = (string) ($data['frame_color'] ?? 'cream');
    $layoutName = (string) ($data['layout'] ?? 'vertical');

    // Basic length limits for metadata fields.
    $filterName = substr($filterName, 0, 50);
    $templateName = substr($templateName, 0, 50);
    $frameColor = substr($frameColor, 0, 30);
    $layoutName = substr($layoutName, 0, 20);
    $packageName = substr((string) $packageName, 0, 50);

    // Ensure storage directory exists.
    $storageDir = __DIR__ . '/storage/photos/';

    if (!is_dir($storageDir) && !mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
        throw new RuntimeException('Folder storage/photos tidak dapat dibuat.');
    }

    if (!is_writable($storageDir)) {
        throw new RuntimeException('Folder storage/photos tidak memiliki izin tulis.');
    }

    // Generate a unique code and PNG filename.
    $sessionCode = bin2hex(random_bytes(16));
    $fileName = $sessionCode . '.png';
    $absolutePath = $storageDir . $fileName;
    $relativePath = 'storage/photos/' . $fileName;

    $bytesWritten = file_put_contents($absolutePath, $imageBinary, LOCK_EX);

    if ($bytesWritten === false || $bytesWritten !== strlen($imageBinary)) {
        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }

        throw new RuntimeException('Foto gagal disimpan ke folder storage/photos.');
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO photo_sessions (
                session_code,
                package_name,
                frame_count,
                filter_name,
                template_name,
                frame_color,
                layout_name,
                photo_path
            ) VALUES (
                :session_code,
                :package_name,
                :frame_count,
                :filter_name,
                :template_name,
                :frame_color,
                :layout_name,
                :photo_path
            )
        ");

        $stmt->execute([
            ':session_code' => $sessionCode,
            ':package_name' => $packageName,
            ':frame_count' => $frameCount,
            ':filter_name' => $filterName,
            ':template_name' => $templateName,
            ':frame_color' => $frameColor,
            ':layout_name' => $layoutName,
            ':photo_path' => $relativePath
        ]);
    } catch (Throwable $databaseError) {
        // Do not leave an orphan PNG if the database insert fails.
        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }

        throw $databaseError;
    }

    // Kirim transaksi ke n8n.
    $n8nWebhookUrl = PHOTO_ROOM_HOOKS['order-saved'] ?? '';
    $automationStatus = 'not_sent';

    $webhookPayload = [
        'event' => 'photobooth.photo_saved',
        'transaction_id' => $transaction['id'] ?? '',
        'session_code' => $sessionCode,
        'package_name' => $packageName,
        'price' => (int) ($transaction['price'] ?? 0),
        'currency' => 'IDR',
        'payment_status' => $transaction['status'] ?? 'PAID',
        'payment_mode' => 'DEMO_QRIS',
        'frame_count' => $frameCount,
        'filter_name' => $filterName,
        'template_name' => $templateName,
        'frame_color' => $frameColor,
        'layout_name' => $layoutName,
        'photo_path' => $relativePath,
        'created_at' => date('Y-m-d H:i:s')
    ];

    if ($n8nWebhookUrl === '') {
        $automationStatus = 'not_configured';
    } elseif (function_exists('curl_init')) {
        $ch = curl_init($n8nWebhookUrl);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(
                $webhookPayload,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8
        ]);

        $webhookResponse = curl_exec($ch);
        $webhookHttpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $webhookError = curl_error($ch);
        curl_close($ch);

        if (
            $webhookResponse !== false &&
            $webhookHttpCode >= 200 &&
            $webhookHttpCode < 300
        ) {
            $automationStatus = 'sent';
        } else {
            $automationStatus = 'failed';
            error_log(
                'n8n webhook failed. HTTP ' . $webhookHttpCode .
                '. cURL error: ' . $webhookError .
                '. Response: ' . (string) $webhookResponse
            );
        }
    } else {
        $automationStatus = 'curl_unavailable';
        error_log('n8n webhook skipped: PHP cURL extension is unavailable.');
    }

    // Photo and database record remain saved even if n8n is offline.
    jsonResponse(200, [
        'success' => true,
        'message' => 'Foto berhasil disimpan ke server.',
        'session_code' => $sessionCode,
        'photo_url' => $relativePath,
        'package_name' => $packageName,
        'frame_count' => $frameCount,
        'automation_status' => $automationStatus
    ]);

} catch (Throwable $error) {
    error_log('save_photo.php error: ' . $error->getMessage());

    jsonResponse(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan saat menyimpan foto ke server. Periksa konfigurasi database dan folder storage.',
        'debug' => $error->getMessage()
    ]);
}
