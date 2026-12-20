<?php
/**
 * Vercel Serverless Front Controller untuk GP Ansor PAC Cimerak.
 * Meneruskan seluruh permintaan halaman PHP secara aman ke file target
 * tanpa melewati batas jumlah Serverless Functions di paket Hobby Vercel.
 */

$rootDir = realpath(__DIR__ . '/..');
if ($rootDir === false) {
    http_response_code(500);
    echo 'Application root directory not found.';
    exit;
}

$requestUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$rawPath    = (string)(parse_url($requestUri, PHP_URL_PATH) ?: '/');
$cleanPath  = ltrim($rawPath, '/');

if ($cleanPath === '' || $cleanPath === 'index.php') {
    $cleanPath = 'index.php';
}

// Redirect rapi bila mengakses folder modul tanpa /index.php
$allowedModules = ['kader', 'banser', 'kaderisasi', 'publikasi', 'galeri', 'users', 'pengaturan'];
if (preg_match('#^modules/(' . implode('|', $allowedModules) . ')/?$#', $cleanPath, $m)) {
    $qs = (string)(parse_url($requestUri, PHP_URL_QUERY) ?? '');
    $to = '/modules/' . $m[1] . '/index.php' . ($qs !== '' ? '?' . $qs : '');
    header('Location: ' . $to, true, 302);
    exit;
}

// Allowlist rute PHP yang boleh dieksekusi (mencegah akses ke config/, layouts/, storage/, supabase/)
$allowedRootPages = [
    'index.php',
    'dashboard.php',
    'berita.php',
    'publikasi.php',
    'galeri.php',
];

$isAllowed = false;
if (in_array($cleanPath, $allowedRootPages, true)) {
    $isAllowed = true;
} elseif (preg_match('#^auth/[a-zA-Z0-9_-]+\.php$#', $cleanPath) === 1) {
    $isAllowed = true;
} elseif (preg_match('#^modules/(' . implode('|', $allowedModules) . ')/[a-zA-Z0-9_-]+\.php$#', $cleanPath) === 1) {
    $isAllowed = true;
}

if (!$isAllowed) {
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 - Halaman Tidak Ditemukan</title></head>'
        . '<body style="font-family:system-ui,sans-serif;text-align:center;padding:4rem;background:#f9fafb;color:#111827">'
        . '<h1 style="font-size:2rem;margin-bottom:.5rem">404 — Halaman Tidak Ditemukan</h1>'
        . '<p style="color:#4b5563;margin-bottom:1.5rem">Alamat yang Anda buka tidak tersedia.</p>'
        . '<a href="/index.php" style="display:inline-block;background:#065f46;color:#fff;padding:.65rem 1.25rem;border-radius:.5rem;text-decoration:none;font-weight:600">Kembali ke Beranda</a>'
        . '</body></html>';
    exit;
}

$targetFile = realpath($rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanPath));
if ($targetFile === false || strpos($targetFile, $rootDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($targetFile)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '404 Not Found';
    exit;
}

// Sinkronkan variabel server & working directory agar require_once relatif dan active menu sidebar berjalan identik
$_SERVER['SCRIPT_NAME']     = '/' . $cleanPath;
$_SERVER['PHP_SELF']        = '/' . $cleanPath;
$_SERVER['SCRIPT_FILENAME'] = $targetFile;

chdir(dirname($targetFile));

require $targetFile;
