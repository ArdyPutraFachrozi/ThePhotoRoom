<?php
/**
 * Shared activity logger for THE PHOTO ROOM.
 * Requires a PDO connection and the photo_delivery_logs table.
 */

function createDeliveryActivity(
    PDO $pdo,
    string $sessionCode,
    string $actionType,
    ?string $recipient,
    string $status = 'pending',
    ?string $details = null
): int {
    $allowedActions = ['download', 'email'];
    $allowedStatuses = ['pending', 'success', 'failed'];

    if (!in_array($actionType, $allowedActions, true)) {
        throw new InvalidArgumentException('Jenis aktivitas tidak valid.');
    }
    if (!in_array($status, $allowedStatuses, true)) {
        throw new InvalidArgumentException('Status aktivitas tidak valid.');
    }

    $stmt = $pdo->prepare("
        INSERT INTO photo_delivery_logs
            (session_code, action_type, recipient, status, details, spreadsheet_status)
        VALUES
            (:session_code, :action_type, :recipient, :status, :details, 'pending')
    ");
    $stmt->execute([
        ':session_code' => strtolower($sessionCode),
        ':action_type' => $actionType,
        ':recipient' => $recipient,
        ':status' => $status,
        ':details' => $details
    ]);

    return (int)$pdo->lastInsertId();
}

function updateDeliveryActivity(PDO $pdo, int $activityId, string $status, ?string $details = null): void
{
    if (!in_array($status, ['pending', 'success', 'failed'], true)) {
        throw new InvalidArgumentException('Status aktivitas tidak valid.');
    }

    $stmt = $pdo->prepare("
        UPDATE photo_delivery_logs
        SET status = :status, details = :details
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute([
        ':status' => $status,
        ':details' => $details,
        ':id' => $activityId
    ]);
}

/**
 * Sends the activity row to n8n, which updates the existing Transactions row by session_code.
 * The MySQL row remains the source of truth if n8n/Sheets is temporarily unavailable.
 */
function syncDeliveryActivityToSpreadsheet(PDO $pdo, int $activityId): bool
{
    // This workflow should be published before using this Production URL.
    $activityWebhook = PHOTO_ROOM_HOOKS['activity-log'] ?? '';

    $stmt = $pdo->prepare("
        SELECT
            l.id,
            l.session_code,
            l.action_type,
            l.recipient,
            l.status,
            l.details,
            l.created_at,
            p.package_name
        FROM photo_delivery_logs l
        LEFT JOIN photo_sessions p ON p.session_code = l.session_code
        WHERE l.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $activityId]);
    $activity = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$activity) {
        return false;
    }

    if ($activityWebhook === '') {
        markSpreadsheetSync($pdo, $activityId, 'failed', 'Sinkronisasi belum dikonfigurasi.');
        return false;
    }

    if (!function_exists('curl_init')) {
        markSpreadsheetSync($pdo, $activityId, 'failed', 'Ekstensi PHP cURL tidak tersedia.');
        return false;
    }

    $payload = [
        'activity_id' => (string)$activity['id'],
        'session_code' => (string)$activity['session_code'],
        'action_type' => (string)$activity['action_type'],
        'recipient' => (string)($activity['recipient'] ?? ''),
        'status' => (string)$activity['status'],
        'details' => (string)($activity['details'] ?? ''),
        'created_at' => (string)$activity['created_at'],
        'package_name' => (string)($activity['package_name'] ?? ''),
        // Counts are cumulative successful activities for this session.
        'download_count' => 0,
        'email_count' => 0
    ];

    // Compute totals from MySQL so Sheets receives the current cumulative counts.
    $countStmt = $pdo->prepare("
        SELECT action_type, COUNT(*) AS total
        FROM photo_delivery_logs
        WHERE session_code = :session_code AND status = 'success'
        GROUP BY action_type
    ");
    $countStmt->execute([':session_code' => $activity['session_code']]);
    foreach ($countStmt->fetchAll(PDO::FETCH_ASSOC) as $countRow) {
        if ($countRow['action_type'] === 'download') {
            $payload['download_count'] = (int)$countRow['total'];
        } elseif ($countRow['action_type'] === 'email') {
            $payload['email_count'] = (int)$countRow['total'];
        }
    }

    $ch = curl_init($activityWebhook);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8
    ]);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $responseData = json_decode((string)$response, true);
    $synced = ($response !== false)
        && ($httpCode >= 200 && $httpCode < 300)
        && is_array($responseData)
        && (($responseData['success'] ?? false) === true);

    if ($synced) {
        markSpreadsheetSync($pdo, $activityId, 'synced', null);
        return true;
    }

    $message = 'Webhook Google Sheets belum berhasil. HTTP ' . $httpCode;
    if ($curlError !== '') {
        $message .= '; ' . $curlError;
    }
    if (is_string($response) && $response !== '') {
        $message .= '; ' . mb_substr($response, 0, 500);
    }

    markSpreadsheetSync($pdo, $activityId, 'failed', $message);
    error_log('Delivery activity Sheets sync failed: ' . $message);
    return false;
}

function markSpreadsheetSync(PDO $pdo, int $activityId, string $syncStatus, ?string $error): void
{
    $stmt = $pdo->prepare("
        UPDATE photo_delivery_logs
        SET spreadsheet_status = :spreadsheet_status,
            spreadsheet_error = :spreadsheet_error
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute([
        ':spreadsheet_status' => $syncStatus,
        ':spreadsheet_error' => $error,
        ':id' => $activityId
    ]);
}
