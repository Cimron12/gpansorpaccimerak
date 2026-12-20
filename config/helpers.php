<?php
/**
 * Helper inti: keamanan, autentikasi, CSRF, flash message, upload, dan utilitas.
 */

if (!function_exists('is_vercel_env')) {
    function is_vercel_env(): bool
    {
        return getenv('VERCEL') !== false
            || isset($_ENV['VERCEL'])
            || isset($_SERVER['VERCEL'])
            || getenv('VERCEL_ENV') !== false;
    }
}

if (!function_exists('is_https_request')) {
    function is_https_request(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'https') {
                return true;
            }
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
            return true;
        }
        return false;
    }
}

if (!function_exists('supabase_client')) {
    function supabase_client(): ?SupabaseClient
    {
        if (isset($GLOBALS['supabase_client']) && $GLOBALS['supabase_client'] instanceof SupabaseClient) {
            return $GLOBALS['supabase_client'];
        }
        return null;
    }
}

if (!function_exists('app_base_url')) {
    function app_base_url(): string
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $envBase = getenv('APP_BASE_URL');
        if ($envBase !== false) {
            $trimmed = trim((string)$envBase);
            $cached  = ($trimmed === '' || $trimmed === '/') ? '' : '/' . trim($trimmed, '/');
            return $cached;
        }

        if (is_vercel_env()) {
            $cached = '';
            return $cached;
        }

        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $appRoot = realpath(__DIR__ . '/..');

        if ($docRoot && $appRoot) {
            $docRootNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
            $appRootNorm = rtrim(str_replace('\\', '/', $appRoot), '/');

            if (stripos($appRootNorm, $docRootNorm) === 0) {
                $relative = substr($appRootNorm, strlen($docRootNorm));
                $cached = ($relative === '' || $relative === '/') ? '' : '/' . ltrim($relative, '/');
                return $cached;
            }
        }

        $cached = '/ansor-cimerak';
        return $cached;
    }
}

if (!function_exists('app_full_url')) {
    function app_full_url(string $relativePath = ''): string
    {
        $scheme = is_https_request() ? 'https' : 'http';
        $host   = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (strpos($host, ',') !== false) {
            $host = trim(explode(',', $host)[0]);
        }
        $base = app_base_url();
        if ($relativePath === '') {
            return $scheme . '://' . $host . $base . '/';
        }
        if (function_exists('use_clean_urls') && use_clean_urls() && function_exists('php_path_to_clean_url')) {
            $clean = php_path_to_clean_url($relativePath);
            if ($clean !== null) {
                return $scheme . '://' . $host . $base . $clean;
            }
        }
        $path = '/' . ltrim($relativePath, '/');
        return $scheme . '://' . $host . $base . $path;
    }
}

if (!function_exists('is_remote_media_url')) {
    function is_remote_media_url(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return false;
        }
        return preg_match('#^https?://#i', trim($value)) === 1;
    }
}

if (!function_exists('media_url')) {
    function media_url(?string $value, string $type = 'publikasi'): string
    {
        $raw = trim((string)($value ?? ''));
        if ($raw === '') {
            return '';
        }
        if (is_remote_media_url($raw)) {
            return $raw;
        }
        $base = app_base_url();
        if ($type === 'galeri') {
            return $base . '/assets/uploads/galeri/' . basename($raw);
        }
        return $base . '/assets/uploads/' . basename($raw);
    }
}

if (!function_exists('media_full_url')) {
    function media_full_url(?string $value, string $type = 'publikasi'): string
    {
        $raw = trim((string)($value ?? ''));
        if ($raw === '') {
            return '';
        }
        if (is_remote_media_url($raw)) {
            return $raw;
        }
        if ($type === 'galeri') {
            return app_full_url('assets/uploads/galeri/' . basename($raw));
        }
        return app_full_url('assets/uploads/' . basename($raw));
    }
}

if (!function_exists('delete_media_file')) {
    function delete_media_file(?string $value, string $localUploadDir): void
    {
        $raw = trim((string)($value ?? ''));
        if ($raw === '') {
            return;
        }
        if (is_remote_media_url($raw)) {
            $sb = supabase_client();
            if ($sb && $sb->isConfigured()) {
                $objectPath = $sb->extractStoragePathFromUrl($raw);
                if ($objectPath !== null) {
                    $sb->deleteStorageObject($objectPath);
                }
            }
            return;
        }
        $localPath = rtrim($localUploadDir, '/\\') . DIRECTORY_SEPARATOR . basename($raw);
        if (is_file($localPath)) {
            @unlink($localPath);
        }
    }
}

if (!function_exists('cleanup_temp_upload')) {
    function cleanup_temp_upload(?string $path, bool $isRemote = false): void
    {
        if ($isRemote && $path !== null && $path !== '' && is_file($path)) {
            @unlink($path);
        }
    }
}

if (!function_exists('csv_safe_cell')) {
    function csv_safe_cell($value): string
    {
        $str = (string)($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }
}

if (!function_exists('send_security_headers')) {
    function send_security_headers(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

if (!function_exists('e')) {
    // Helper untuk mencegah XSS saat menampilkan data ke HTML
    function e($string): string
    {
        return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('str_excerpt')) {
    function str_excerpt(?string $text, int $limit = 140): string
    {
        $plain = trim(strip_tags((string)($text ?? '')));
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($plain, 'UTF-8') <= $limit) {
                return $plain;
            }
            return mb_substr($plain, 0, $limit, 'UTF-8') . '...';
        }
        if (strlen($plain) <= $limit) {
            return $plain;
        }
        return substr($plain, 0, $limit) . '...';
    }
}

if (!function_exists('redirect_to')) {
    function redirect_to(string $relativePath): void
    {
        $base = app_base_url();
        if (function_exists('use_clean_urls') && use_clean_urls() && function_exists('php_path_to_clean_url')) {
            $clean = php_path_to_clean_url($relativePath);
            if ($clean !== null) {
                header('Location: ' . $base . $clean);
                exit;
            }
        }
        $path = '/' . ltrim($relativePath, '/');
        header('Location: ' . $base . $path);
        exit;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf(): bool
    {
        $token = $_POST['_csrf_token'] ?? '';
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        return is_string($token) && $sessionToken !== '' && hash_equals($sessionToken, $token);
    }
}

if (!function_exists('set_flash')) {
    function set_flash(string $type, string $message): void
    {
        $_SESSION['_flash'] = [
            'type'    => $type, // 'success' | 'error' | 'warning' | 'info'
            'message' => $message,
        ];
    }
}

if (!function_exists('get_flash')) {
    function get_flash(): ?array
    {
        if (!isset($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return isset($_SESSION['id_user']) && (int)$_SESSION['id_user'] > 0;
    }
}

if (!function_exists('is_impersonating')) {
    function is_impersonating(): bool
    {
        return isset($_SESSION['impersonator'])
            && is_array($_SESSION['impersonator'])
            && !empty($_SESSION['impersonator']['id_user'])
            && ($_SESSION['impersonator']['role'] ?? '') === 'pac';
    }
}

if (!function_exists('require_login')) {
    function require_login(): void
    {
        if (!is_logged_in()) {
            set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
            redirect_to('auth/login.php');
        }
    }
}

if (!function_exists('require_role')) {
    function require_role(string $expectedRole): void
    {
        require_login();
        if (($_SESSION['role'] ?? '') !== $expectedRole) {
            set_flash('error', 'Anda tidak memiliki izin untuk mengakses halaman tersebut.');
            redirect_to('dashboard.php');
        }
    }
}

if (!function_exists('get_logo_url')) {
    function get_logo_url(): string
    {
        static $logoFile = null;
        if ($logoFile === null) {
            $logoFile = 'logo-ansor.png';
            foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
                if (is_file(__DIR__ . "/../assets/logo-ansor.{$ext}")) {
                    $logoFile = "logo-ansor.{$ext}";
                    break;
                }
            }
        }
        return app_base_url() . '/assets/' . $logoFile;
    }
}

if (!function_exists('is_valid_date')) {
    function is_valid_date(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}

if (!function_exists('format_tanggal_id')) {
    function format_tanggal_id(?string $dateStr): string
    {
        if ($dateStr === null || trim($dateStr) === '') {
            return '';
        }
        $ts = strtotime($dateStr);
        if ($ts === false) {
            return '';
        }
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $m = (int)date('n', $ts);
        return date('j', $ts) . ' ' . ($bulan[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    }
}

if (!function_exists('format_bytes_human')) {
    function format_bytes_human(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }
        if ($bytes < 1073741824) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        return round($bytes / 1073741824, 2) . ' GB';
    }
}

if (!function_exists('get_directory_stats')) {
    function get_directory_stats(string $dir): array
    {
        if (!is_dir($dir)) {
            return ['files' => 0, 'bytes' => 0];
        }
        $files = 0;
        $bytes = 0;
        try {
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $item) {
                if (!$item->isFile()) {
                    continue;
                }
                $name = $item->getFilename();
                if ($name === '' || $name[0] === '.') {
                    continue;
                }
                $files++;
                $bytes += (int)$item->getSize();
            }
        } catch (Throwable $e) {
            // Abaikan bila direktori tidak dapat dibaca
        }
        return ['files' => $files, 'bytes' => $bytes];
    }
}

if (!function_exists('optimize_uploaded_image')) {
    /**
     * Kompresi & resize otomatis gambar menggunakan PHP GD (aman & fail-safe).
     */
    function optimize_uploaded_image(string $filePath, string $mime, int $maxEdge = 1400, int $quality = 82): array
    {
        $origBytes = is_file($filePath) ? (int)filesize($filePath) : 0;
        $fallback  = [
            'orig_bytes'  => $origBytes,
            'final_bytes' => $origBytes,
            'compressed'  => false,
            'resized'     => false,
        ];

        if ($origBytes <= 0 || !extension_loaded('gd')) {
            return $fallback;
        }

        $src = null;
        if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
            $src = @imagecreatefromjpeg($filePath);
        } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
            $src = @imagecreatefrompng($filePath);
        } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $src = @imagecreatefromwebp($filePath);
        }

        if (!$src) {
            return $fallback;
        }

        // Perbaiki orientasi kamera HP pada JPEG jika ekstensi EXIF tersedia
        if ($mime === 'image/jpeg' && function_exists('exif_read_data') && function_exists('imagerotate')) {
            $exif = @exif_read_data($filePath);
            $orientation = (int)($exif['Orientation'] ?? 1);
            $angle = 0;
            if ($orientation === 3) {
                $angle = 180;
            } elseif ($orientation === 6) {
                $angle = -90;
            } elseif ($orientation === 8) {
                $angle = 90;
            }
            if ($angle !== 0) {
                $rotated = @imagerotate($src, $angle, 0);
                if ($rotated) {
                    imagedestroy($src);
                    $src = $rotated;
                }
            }
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return $fallback;
        }

        $maxEdge = max(600, min(2400, $maxEdge));
        $quality = max(55, min(95, $quality));

        $longest = max($srcW, $srcH);
        $resized = false;
        $dstW    = $srcW;
        $dstH    = $srcH;

        if ($longest > $maxEdge) {
            $ratio   = $maxEdge / $longest;
            $dstW    = max(1, (int)round($srcW * $ratio));
            $dstH    = max(1, (int)round($srcH * $ratio));
            $resized = true;
        }

        $dst = imagecreatetruecolor($dstW, $dstH);
        if (!$dst) {
            imagedestroy($src);
            return $fallback;
        }

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $transparent);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        imagedestroy($src);

        $tmpPath = $filePath . '.opt.tmp';
        $saved   = false;

        if ($mime === 'image/jpeg' && function_exists('imagejpeg')) {
            imageinterlace($dst, true);
            $saved = @imagejpeg($dst, $tmpPath, $quality);
        } elseif ($mime === 'image/png' && function_exists('imagepng')) {
            $saved = @imagepng($dst, $tmpPath, 7);
        } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
            $saved = @imagewebp($dst, $tmpPath, $quality);
        }

        imagedestroy($dst);

        if (!$saved || !is_file($tmpPath)) {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
            return $fallback;
        }

        $newBytes = (int)filesize($tmpPath);
        if ($newBytes > 0 && ($resized || $newBytes < $origBytes)) {
            if (@rename($tmpPath, $filePath)) {
                return [
                    'orig_bytes'  => $origBytes,
                    'final_bytes' => $newBytes,
                    'compressed'  => ($newBytes < $origBytes),
                    'resized'     => $resized,
                ];
            }
        }

        @unlink($tmpPath);
        return $fallback;
    }
}

if (!function_exists('handle_image_upload')) {
    /**
     * Validasi, simpan, dan kompresi otomatis gambar publikasi/galeri dengan aman.
     * Mengembalikan ['filename', 'error', 'orig_bytes', 'final_bytes', 'compressed', 'resized', 'path', 'mime']
     */
    function handle_image_upload(array $file, string $uploadDir, int $maxBytes = 2097152, string $prefix = 'berita_', array $options = []): array
    {
        $empty = [
            'filename'     => null,
            'error'        => null,
            'orig_bytes'   => 0,
            'final_bytes'  => 0,
            'compressed'   => false,
            'resized'      => false,
            'path'         => null,
            'mime'         => null,
            'is_remote'    => false,
            'storage_path' => null,
        ];

        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return $empty;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errMap = [
                UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas server.',
                UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas formulir.',
                UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian. Silakan coba lagi.',
                UPLOAD_ERR_NO_TMP_DIR => 'Direktori sementara server tidak tersedia.',
                UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk server.',
            ];
            $empty['error'] = $errMap[$file['error']] ?? 'Terjadi kesalahan saat mengunggah gambar.';
            return $empty;
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            $empty['error'] = 'File unggahan tidak valid.';
            return $empty;
        }

        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            $maxMb = rtrim(rtrim(number_format($maxBytes / 1048576, 1, '.', ''), '0'), '.');
            $empty['error'] = 'Ukuran gambar maksimal ' . $maxMb . ' MB.';
            return $empty;
        }

        // Validasi tipe MIME asli dari isi file (bukan hanya ekstensi)
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
            }
        } elseif (function_exists('getimagesize')) {
            $imgInfo = @getimagesize($file['tmp_name']);
            $mime = $imgInfo['mime'] ?? null;
        }

        if (!$mime || !isset($allowedMimes[$mime])) {
            $empty['error'] = 'Format gambar tidak valid. Gunakan file JPG, PNG, atau WEBP asli.';
            return $empty;
        }

        // Pastikan gambar bisa dibaca dimensinya
        if (@getimagesize($file['tmp_name']) === false) {
            $empty['error'] = 'File gambar rusak atau tidak dapat diproses.';
            return $empty;
        }

        $sb          = supabase_client();
        $useSupabase = ($sb !== null && $sb->isConfigured());

        $safePrefix = (string)preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix);
        if ($safePrefix === '') {
            $safePrefix = 'img_';
        }
        $safeExt  = $allowedMimes[$mime];
        $filename = $safePrefix . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $safeExt;

        $workDir = $useSupabase
            ? (rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'ansor_uploads')
            : rtrim($uploadDir, '/\\');

        if (!is_dir($workDir) && !@mkdir($workDir, 0755, true)) {
            $empty['error'] = 'Direktori unggahan tidak dapat dibuat di server.';
            return $empty;
        }

        $target = $workDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            $empty['error'] = 'Gagal menyimpan gambar ke server.';
            return $empty;
        }

        $origBytes  = (int)filesize($target);
        $finalBytes = $origBytes;
        $compressed = false;
        $resized    = false;

        $compressEnabled = array_key_exists('compress_enabled', $options)
            ? (bool)$options['compress_enabled']
            : true;

        if ($compressEnabled) {
            $maxEdge = (int)($options['compress_max_width'] ?? 1400);
            $quality = (int)($options['compress_quality'] ?? 82);
            $opt     = optimize_uploaded_image($target, $mime, $maxEdge, $quality);
            $origBytes  = $opt['orig_bytes'];
            $finalBytes = $opt['final_bytes'];
            $compressed = $opt['compressed'];
            $resized    = $opt['resized'];
        }

        if ($useSupabase) {
            $subfolder  = (strpos($safePrefix, 'galeri') === 0 || strtolower(basename($uploadDir)) === 'galeri')
                ? 'galeri'
                : 'publikasi';
            $objectPath = $subfolder . '/' . $filename;
            $up         = $sb->uploadStorageObject($objectPath, $target, $mime);
            if (empty($up['ok'])) {
                @unlink($target);
                $empty['error'] = (string)($up['error'] ?? 'Gagal mengunggah gambar ke Supabase Storage.');
                return $empty;
            }

            return [
                'filename'     => (string)$up['public_url'],
                'error'        => null,
                'orig_bytes'   => $origBytes,
                'final_bytes'  => $finalBytes,
                'compressed'   => $compressed,
                'resized'      => $resized,
                'path'         => $target,
                'mime'         => $mime,
                'is_remote'    => true,
                'storage_path' => (string)$up['object_path'],
            ];
        }

        return [
            'filename'     => $filename,
            'error'        => null,
            'orig_bytes'   => $origBytes,
            'final_bytes'  => $finalBytes,
            'compressed'   => $compressed,
            'resized'      => $resized,
            'path'         => $target,
            'mime'         => $mime,
            'is_remote'    => false,
            'storage_path' => null,
        ];
    }
}

if (!function_exists('post_gdrive_webapp')) {
    /**
     * Kirim permintaan JSON ke Google Apps Script Web App secara aman.
     */
    function post_gdrive_webapp(string $url, array $payload, int $timeout = 20): array
    {
        $url = trim($url);
        if ($url === '' || stripos($url, 'https://script.google.com/') !== 0) {
            return ['ok' => false, 'data' => null, 'error' => 'URL Web App harus diawali https://script.google.com/'];
        }

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'data' => null, 'error' => 'Ekstensi PHP cURL belum aktif di server.'];
        }

        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonBody === false) {
            return ['ok' => false, 'data' => null, 'error' => 'Gagal menyiapkan data untuk dikirim ke Google Drive.'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $raw      = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'data' => null, 'error' => 'Gagal terhubung ke Google Drive: ' . ($curlErr ?: 'Koneksi terputus')];
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'data' => null, 'error' => 'Respon Google Apps Script tidak valid (HTTP ' . $httpCode . '). Pastikan Web App di-deploy dengan akses "Anyone / Siapa saja".'];
        }

        if (empty($decoded['ok'])) {
            return ['ok' => false, 'data' => $decoded, 'error' => (string)($decoded['error'] ?? 'Google Apps Script menolak permintaan.')];
        }

        return ['ok' => true, 'data' => $decoded, 'error' => null];
    }
}

if (!function_exists('test_gdrive_connection')) {
    function test_gdrive_connection(array $settings): array
    {
        return post_gdrive_webapp((string)($settings['drive_webapp_url'] ?? ''), [
            'action'    => 'ping',
            'token'     => (string)($settings['drive_secret_token'] ?? ''),
            'folder_id' => (string)($settings['drive_folder_id'] ?? ''),
        ], 15);
    }
}

if (!function_exists('backup_image_to_gdrive')) {
    /**
     * Backup gambar ke Google Drive melalui Google Apps Script Web App.
     * Non-blocking/fail-safe: tidak menggagalkan upload lokal bila koneksi offline.
     */
    function backup_image_to_gdrive(string $filePath, string $filename, string $subfolder, array $settings): array
    {
        if (empty($settings['drive_enabled']) || empty($settings['drive_webapp_url'])) {
            return ['skipped' => true, 'ok' => false, 'file_id' => null, 'drive_url' => null, 'error' => null];
        }

        $rawBytes = false;
        if (is_remote_media_url($filePath)) {
            if (function_exists('curl_init')) {
                $ch = curl_init($filePath);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_TIMEOUT        => 20,
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);
                $dl = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($dl !== false && $code >= 200 && $code < 300) {
                    $rawBytes = $dl;
                }
            }
            if ($rawBytes === false) {
                return ['skipped' => false, 'ok' => false, 'file_id' => null, 'drive_url' => null, 'error' => 'Gagal mengunduh file dari cloud storage.'];
            }
        } else {
            if (!is_file($filePath)) {
                return ['skipped' => false, 'ok' => false, 'file_id' => null, 'drive_url' => null, 'error' => 'File lokal tidak ditemukan.'];
            }
            $rawBytes = @file_get_contents($filePath);
            if ($rawBytes === false) {
                return ['skipped' => false, 'ok' => false, 'file_id' => null, 'drive_url' => null, 'error' => 'Gagal membaca file lokal.'];
            }
        }

        $cleanName = basename((string)(parse_url($filename, PHP_URL_PATH) ?: $filename));
        $ext       = strtolower(pathinfo($cleanName, PATHINFO_EXTENSION));
        $mimeMap   = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $mime      = $mimeMap[$ext] ?? 'image/jpeg';

        $res = post_gdrive_webapp((string)$settings['drive_webapp_url'], [
            'action'    => 'upload',
            'token'     => (string)($settings['drive_secret_token'] ?? ''),
            'folder_id' => (string)($settings['drive_folder_id'] ?? ''),
            'subfolder' => trim($subfolder, '/'),
            'filename'  => $cleanName,
            'mime_type' => $mime,
            'data'      => base64_encode($rawBytes),
        ], 25);

        if (!$res['ok']) {
            return ['skipped' => false, 'ok' => false, 'file_id' => null, 'drive_url' => null, 'error' => $res['error']];
        }

        return [
            'skipped'   => false,
            'ok'        => true,
            'file_id'   => (string)($res['data']['file_id'] ?? ''),
            'drive_url' => (string)($res['data']['web_view_url'] ?? ''),
            'error'     => null,
        ];
    }
}
