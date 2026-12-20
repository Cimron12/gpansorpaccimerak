<?php
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/routes.php';
require_once __DIR__ . '/supabase_client.php';
require_once __DIR__ . '/supabase_session.php';
require_once __DIR__ . '/supabase_store.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/storage.php';

SupabaseClient::loadLocalEnv(__DIR__ . '/..');

$supabase = SupabaseClient::fromEnv();
$GLOBALS['supabase_client'] = $supabase;

$isHttps = is_https_request();

if (session_status() === PHP_SESSION_NONE) {
    if ($supabase->isConfigured()) {
        $sessionHandler = new SupabaseSessionHandler($supabase, 86400);
        session_set_save_handler($sessionHandler, true);
    } elseif (is_vercel_env()) {
        $tmpSessions = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'php_sessions';
        if (!is_dir($tmpSessions)) {
            @mkdir($tmpSessions, 0700, true);
        }
        if (is_dir($tmpSessions) && is_writable($tmpSessions)) {
            @session_save_path($tmpSessions);
        }
    }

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

send_security_headers();

// Gunakan Supabase PostgreSQL bila environment variable Supabase tersedia;
// fallback otomatis ke LocalStore (JSON lokal) untuk pengembangan offline di XAMPP.
if ($supabase->isConfigured()) {
    $store = new SupabaseStore($supabase);
} else {
    $store = new LocalStore(__DIR__ . '/../storage/db');
}

$base_url = app_base_url();
