<?php
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

if (session_status() === PHP_SESSION_NONE) {
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/; samesite=Lax', '', $isHttps, true);
    }
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/storage.php';

send_security_headers();

// Penyimpanan lokal berbasis file (bekerja penuh hanya dengan Apache, tanpa MySQL)
$store = new LocalStore(__DIR__ . '/../storage/db');

$base_url = app_base_url();
