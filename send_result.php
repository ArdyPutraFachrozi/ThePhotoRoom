<?php
session_start();

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/delivery_logger.php';

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Returns a corrected address only for a small set of common domain typos.
 * This is a suggestion, never an automatic correction.
 */
function suggestCorrectedEmailDomain(string $email): ?string
{
    $atPosition = strrpos($email, '@');
    if ($atPosition === false || $atPosition === 0) {
        return null;
    }

    $localPart = substr($email, 0, $atPosition);
    $domain = strtolower(substr($email, $atPosition + 1));

    $knownTypos = [
        'gmial.com' => 'gmail.com',
        'gmai.com' => 'gmail.com',
        'gmal.com' => 'gmail.com',
        'gamil.com' => 'gmail.com',
        'gmail.con' => 'gmail.com',
        'gmail.cmo' => 'gmail.com',
        'hotmial.com' => 'hotmail.com',
        'hotmai.com' => 'hotmail.com',
        'hotmal.com' => 'hotmail.com',
        'hotmail.con' => 'hotmail.com',
        'yaho.com' => 'yahoo.com',
        'yahooo.com' => 'yahoo.com',
        'yahho.com' => 'yahoo.com',
        'yahoo.con' => 'yahoo.com',
        'outlok.com' => 'outlook.com',
        'outllok.com' => 'outlook.com',
        'outlook.con' => 'outlook.com',
        'iclould.com' => 'icloud.com',
        'icloud.con' => 'icloud.com',
    ];

    if (!isset($knownTypos[$domain])) {
        return null;
    }

    return $localPart . '@' . $knownTypos[$domain];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

if (!isset($_SESSION['transaction']) || ($_SESSION['transaction']['status'] ?? '') !== 'PAID') {
    respond(403, ['success' => false, 'message' => 'Sesi transaksi tidak aktif.']);
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    respond(500, ['success' => false, 'message' => 'Koneksi database tidak tersedia.']);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    respond(400, ['success' => false, 'message' => 'Request JSON tidak valid.']);
}

$sessionCode = strtolower(trim((string)($input['session_code'] ?? '')));
$method = strtolower(trim((string)($input['method'] ?? '')));
$recipient = trim((string)($input['recipient'] ?? ''));

if (!preg_match('/\A[a-f0-9]{32}\z/', $sessionCode)) {
    respond(400, ['success' => false, 'message' => 'Kode sesi foto tidak valid.']);
}

if ($method !== 'email') {
    respond(400, ['success' => false, 'message' => 'Saat ini pengiriman hanya tersedia melalui email.']);
}

if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    respond(422, [
        'success' => false,
        'message' => 'Format alamat email tidak valid. Periksa kembali nama dan domain email yang dimasukkan.'
    ]);
}

$emailSuggestion = suggestCorrectedEmailDomain($recipient);
if ($emailSuggestion !== null) {
    respond(422, [
        'success' => false,
        'message' => 'Domain email kemungkinan salah ketik.',
        'suggestion' => $emailSuggestion
    ]);
}

if (!function_exists('curl_init') || !class_exists('CURLFile')) {
    respond(500, ['success' => false, 'message' => 'Ekstensi PHP cURL belum aktif di hosting.']);
}

// Gunakan URL produksi dari konfigurasi lokal.
$n8nWebhookUrl = PHOTO_ROOM_HOOKS['send-email'] ?? '';

if ($n8nWebhookUrl === '') {
    respond(503, ['success' => false, 'message' => 'Layanan email belum dikonfigurasi.']);
}

$activityId = null;

try {
    $stmt = $pdo->prepare("
        SELECT session_code, package_name, frame_count, photo_path
        FROM photo_sessions
        WHERE session_code = :session_code
        LIMIT 1
    ");
    $stmt->execute([':session_code' => $sessionCode]);
    $photo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$photo) {
        respond(404, ['success' => false, 'message' => 'Data hasil foto tidak ditemukan.']);
    }

    $expectedFileName = $sessionCode . '.png';
    $expectedRelativePath = 'storage/photos/' . $expectedFileName;

    if (($photo['photo_path'] ?? '') !== $expectedRelativePath) {
        respond(404, ['success' => false, 'message' => 'Lokasi file foto tidak valid.']);
    }

    $absolutePhotoPath = __DIR__ . DIRECTORY_SEPARATOR . 'storage'
        . DIRECTORY_SEPARATOR . 'photos' . DIRECTORY_SEPARATOR . $expectedFileName;

    if (!is_file($absolutePhotoPath) || !is_readable($absolutePhotoPath)) {
        respond(404, ['success' => false, 'message' => 'File foto tidak ditemukan di server.']);
    }

    // Keep this limit conservative for the n8n webhook request payload.
    $photoSize = filesize($absolutePhotoPath);
    if ($photoSize === false || $photoSize > 14 * 1024 * 1024) {
        respond(413, ['success' => false, 'message' => 'Ukuran foto terlalu besar untuk dikirim. Maksimal 14 MB.']);
    }

    $fileName = 'the-photo-room-' . $sessionCode . '.png';
    $packageName = (string)($photo['package_name'] ?? 'Photobooth');
    $frameCount = (int)($photo['frame_count'] ?? 0);

    // Record the delivery attempt in MySQL before handing the email to n8n.
    $activityId = createDeliveryActivity(
        $pdo,
        $sessionCode,
        'email',
        $recipient,
        'pending',
        'Pengiriman email melalui n8n sedang diproses.'
    );

    // Multipart form-data: n8n receives text fields in $json.body
    // and the uploaded PNG as the binary property named "photo".
    $postFields = [
        'session_code' => $sessionCode,
        'recipient' => $recipient,
        'package_name' => $packageName,
        'frame_count' => (string)$frameCount,
        'photo' => curl_file_create($absolutePhotoPath, 'image/png', $fileName),
    ];

    $ch = curl_init($n8nWebhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'ngrok-skip-browser-warning: true',
        ],
        CURLOPT_POSTFIELDS => $postFields,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $n8nResponse = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $emailSent = ($n8nResponse !== false) && ($httpCode >= 200 && $httpCode < 300);

    if (!$emailSent) {
        $responseSnippet = trim((string)$n8nResponse);
        if (strlen($responseSnippet) > 500) {
            $responseSnippet = substr($responseSnippet, 0, 500);
        }

        $failureMessage = 'Pengiriman email melalui n8n belum berhasil. HTTP ' . $httpCode . '.';
        if ($curlError !== '') {
            $failureMessage .= ' ' . $curlError;
        } elseif ($responseSnippet !== '') {
            $failureMessage .= ' Respons: ' . $responseSnippet;
        }

        error_log('Photo email delivery via n8n failed. HTTP ' . $httpCode . '; ' . $curlError . '; ' . (string)$n8nResponse);

        if ($activityId !== null) {
            updateDeliveryActivity($pdo, $activityId, 'failed', $failureMessage);
            syncDeliveryActivityToSpreadsheet($pdo, $activityId);
        }

        respond(502, ['success' => false, 'message' => $failureMessage]);
    }

    // The webhook must be configured to respond after the Send Email node finishes.
    updateDeliveryActivity(
        $pdo,
        $activityId,
        'success',
        'Email berhasil diproses oleh workflow n8n. HTTP ' . $httpCode
    );
    syncDeliveryActivityToSpreadsheet($pdo, $activityId);

    respond(200, [
        'success' => true,
        'message' => 'Hasil foto berhasil dikirim ke email melalui n8n.',
        'activity_id' => $activityId,
    ]);

} catch (Throwable $error) {
    error_log('send_result.php error: ' . $error->getMessage());

    if ($activityId !== null) {
        try {
            updateDeliveryActivity(
                $pdo,
                $activityId,
                'failed',
                'Terjadi kesalahan saat memproses pengiriman email melalui n8n.'
            );
            syncDeliveryActivityToSpreadsheet($pdo, $activityId);
        } catch (Throwable $logError) {
            error_log('Unable to finalize email activity log: ' . $logError->getMessage());
        }
    }

    respond(500, ['success' => false, 'message' => 'Terjadi kesalahan pada server saat memproses pengiriman foto.']);
}
?>
