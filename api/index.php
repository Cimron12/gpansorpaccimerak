<?php
/**
 * Vercel Serverless Front Controller untuk GP Ansor PAC Cimerak.
 * Mendukung Clean URL penuh (tanpa ekstensi .php & tanpa path internal /modules/),
 * otomatis mengalihkan URL .php lama ke Clean URL (301), dan menulis ulang
 * seluruh tautan internal HTML agar alamat di browser selalu bersih.
 */

$rootDir = realpath(__DIR__ . '/..');
if ($rootDir === false) {
    http_response_code(500);
    echo 'Application root directory not found.';
    exit;
}

require_once $rootDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'routes.php';

$requestUri    = (string)($_SERVER['REQUEST_URI'] ?? '/');
$requestMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$rawPath       = (string)(parse_url($requestUri, PHP_URL_PATH) ?: '/');
$rawQuery      = (string)(parse_url($requestUri, PHP_URL_QUERY) ?? '');
$trimmedPath   = trim($rawPath, '/');

$routes        = app_clean_routes();
$targetRelPath = null;

// 1. Rute dinamis artikel berita: /berita/{slug}
if (preg_match('#^berita/([a-zA-Z0-9_-]+)$#', $trimmedPath, $m) === 1) {
    $_GET['slug']  = $m[1];
    $targetRelPath = 'berita.php';
}
// 2. Rute Clean URL utama (/, /publikasi, /galeri, /login, /dashboard, /kader, /admin/users, dst.)
elseif (isset($routes[$trimmedPath])) {
    // Jika akses /berita?slug=... via GET, arahkan ke /berita/{slug} yang lebih rapi
    if ($trimmedPath === 'berita' && in_array($requestMethod, ['GET', 'HEAD'], true) && $rawQuery !== '') {
        $cleanBerita = php_path_to_clean_url('berita.php?' . $rawQuery);
        if ($cleanBerita !== null && $cleanBerita !== '/berita?' . $rawQuery) {
            header('Location: ' . $cleanBerita, true, 301);
            exit;
        }
    }
    $targetRelPath = $routes[$trimmedPath];
}
// 3. Kompatibilitas URL lama (*.php atau /modules/...) -> otomatis redirect 301 ke Clean URL
else {
    $legacyTarget = null;
    $allowedModules = ['kader', 'banser', 'kaderisasi', 'publikasi', 'galeri', 'users', 'pengaturan'];

    if (preg_match('#^modules/(' . implode('|', $allowedModules) . ')$#', $trimmedPath, $m) === 1) {
        $legacyTarget = 'modules/' . $m[1] . '/index.php';
    } else {
        $reverseMap = app_php_to_clean_map();
        if (isset($reverseMap[$trimmedPath])) {
            $legacyTarget = $trimmedPath;
        }
    }

    if ($legacyTarget !== null) {
        if (in_array($requestMethod, ['GET', 'HEAD'], true)) {
            $cleanDest = php_path_to_clean_url($legacyTarget . ($rawQuery !== '' ? '?' . $rawQuery : ''));
            if ($cleanDest !== null) {
                header('Location: ' . $cleanDest, true, 301);
                exit;
            }
        }
        // Untuk POST dari tab lama, tetap proses agar data tidak hilang
        $targetRelPath = $legacyTarget;
    }
}

if ($targetRelPath === null) {
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 - Halaman Tidak Ditemukan</title></head>'
        . '<body style="font-family:system-ui,sans-serif;text-align:center;padding:4rem;background:#f9fafb;color:#111827">'
        . '<h1 style="font-size:2rem;margin-bottom:.5rem">404 — Halaman Tidak Ditemukan</h1>'
        . '<p style="color:#4b5563;margin-bottom:1.5rem">Alamat yang Anda buka tidak tersedia.</p>'
        . '<a href="/" style="display:inline-block;background:#065f46;color:#fff;padding:.65rem 1.25rem;border-radius:.5rem;text-decoration:none;font-weight:600">Kembali ke Beranda</a>'
        . '</body></html>';
    exit;
}

$targetFile = realpath($rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $targetRelPath));
if ($targetFile === false || strpos($targetFile, $rootDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($targetFile)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '404 Not Found';
    exit;
}

// Sinkronkan variabel server & working directory agar require_once relatif dan active menu sidebar berjalan identik
$_SERVER['SCRIPT_NAME']     = '/' . $targetRelPath;
$_SERVER['PHP_SELF']        = '/' . $targetRelPath;
$_SERVER['SCRIPT_FILENAME'] = $targetFile;

chdir(dirname($targetFile));

// Tulis ulang seluruh link internal HTML ke Clean URL (otomatis melewati CSV/non-HTML)
ob_start(static function (string $buffer) use ($targetRelPath): string {
    return rewrite_html_clean_urls($buffer, $targetRelPath);
});

require $targetFile;
