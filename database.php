<?php
// Konfigurasi lokal tidak disertakan dalam repositori.
$settingsPath = __DIR__ . '/local.php';
if (!is_file($settingsPath)) {
    http_response_code(503);
    exit('Konfigurasi server belum tersedia. Lihat README proyek.');
}
$settings = require $settingsPath;
$host = $settings['host'];
$dbname = $settings['dbname'];
$username = $settings['username'];
$password = $settings['password'];
define('PHOTO_ROOM_HOOKS', $settings['webhooks'] ?? []);
unset($settings);

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    http_response_code(500);
    die('Database connection failed.');
}
