<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/database.php';

date_default_timezone_set('Asia/Jakarta');

// Webhook khusus workflow survei THE PHOTO ROOM di n8n.
$n8nWebhookUrl = PHOTO_ROOM_HOOKS['survey-submit'] ?? '';

function respond(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['success' => false, 'message' => 'Metode request tidak diizinkan.']);
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!is_array($data)) {
    respond(400, ['success' => false, 'message' => 'Data survei tidak valid.']);
}

$sessionCode = $data['session_code'] ?? '';
if (!is_string($sessionCode) || !preg_match('/\A[a-f0-9]{32}\z/i', $sessionCode)) {
    respond(400, ['success' => false, 'message' => 'Kode sesi tidak valid.']);
}
$sessionCode = strtolower($sessionCode);

try {
    $sessionStmt = $pdo->prepare('SELECT session_code FROM photo_sessions WHERE session_code = :session_code LIMIT 1');
    $sessionStmt->execute([':session_code' => $sessionCode]);
    $photoSession = $sessionStmt->fetch(PDO::FETCH_ASSOC);

    if (!$photoSession) {
        respond(404, ['success' => false, 'message' => 'Sesi foto tidak ditemukan.']);
    }
} catch (PDOException $e) {
    error_log('Survey session validation error: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'Gagal memvalidasi sesi foto.']);
}

$answers = [];
for ($i = 1; $i <= 10; $i++) {
    $key = 'q' . $i;
    $value = $data[$key] ?? null;

    if (filter_var($value, FILTER_VALIDATE_INT) === false || (int)$value < 1 || (int)$value > 5) {
        respond(422, ['success' => false, 'message' => 'Semua pernyataan wajib dijawab dengan skala 1 sampai 5.']);
    }

    $answers[$key] = (int)$value;
}

// Perhitungan System Usability Scale (SUS): item ganjil = jawaban - 1,
// item genap = 5 - jawaban. Total kontribusi dikalikan 2,5.
$susTotal = 0;
for ($i = 1; $i <= 10; $i++) {
    $answer = $answers['q' . $i];
    $susTotal += ($i % 2 === 1) ? ($answer - 1) : (5 - $answer);
}
$susScore = $susTotal * 2.5;

try {
    $responseId = bin2hex(random_bytes(16));
} catch (Exception $e) {
    error_log('Survey response ID generation error: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'Tidak dapat membuat ID respons survei.']);
}

$payload = array_merge([
    'response_id' => $responseId,
    'submitted_at' => date('Y-m-d H:i:s'),
    'session_code' => $sessionCode,
    'survey_type' => 'SUS',
], $answers, [
    'sus_score' => $susScore
]);

if (!function_exists('curl_init')) {
    respond(500, ['success' => false, 'message' => 'Modul cURL belum tersedia pada server.']);
}

if ($n8nWebhookUrl === '') {
    respond(503, ['success' => false, 'message' => 'Layanan survei belum dikonfigurasi.']);
}

$curl = curl_init($n8nWebhookUrl);
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 30,
]);

$webhookResponse = curl_exec($curl);
$curlError = curl_error($curl);
$httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($webhookResponse === false || $httpCode < 200 || $httpCode >= 300) {
    error_log('Survey n8n webhook error. HTTP: ' . $httpCode . '; cURL: ' . $curlError . '; response: ' . (string)$webhookResponse);
    respond(502, ['success' => false, 'message' => 'Survei belum berhasil disimpan. Pastikan workflow n8n aktif dan koneksi tunnel berjalan, lalu coba lagi.']);
}

// Jika n8n mengirim JSON success:false, jangan tampilkan status berhasil.
$webhookJson = json_decode((string)$webhookResponse, true);
if (is_array($webhookJson) && array_key_exists('success', $webhookJson) && $webhookJson['success'] !== true) {
    error_log('Survey n8n workflow rejected the response: ' . (string)$webhookResponse);
    respond(502, ['success' => false, 'message' => 'Workflow survei menolak penyimpanan data. Silakan coba lagi.']);
}

respond(200, [
    'success' => true,
    'message' => 'Jawaban survei berhasil disimpan.',
    'response_id' => $responseId,
    'sus_score' => $susScore
]);
