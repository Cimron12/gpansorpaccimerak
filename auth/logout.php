<?php
require_once '../config/koneksi.php';

// Hanya proses logout lewat POST + CSRF yang valid untuk mencegah Logout CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect_to(is_logged_in() ? 'dashboard.php' : 'index.php');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    if (PHP_VERSION_ID >= 70300) {
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    } else {
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
}

session_destroy();
redirect_to('index.php');
