<?php
/**
 * Pemetaan Clean URL (tanpa ekstensi .php dan tanpa path internal /modules/).
 * Sumber kebenaran tunggal untuk router Vercel (api/index.php), redirect_to(),
 * app_full_url(), dan penulisan ulang tautan HTML otomatis.
 */

if (!function_exists('use_clean_urls')) {
    function use_clean_urls(): bool
    {
        $env = getenv('CLEAN_URLS');
        if ($env !== false) {
            return in_array(strtolower(trim((string)$env)), ['1', 'true', 'yes', 'on'], true);
        }
        return getenv('VERCEL') !== false
            || isset($_ENV['VERCEL'])
            || isset($_SERVER['VERCEL'])
            || getenv('VERCEL_ENV') !== false;
    }
}

if (!function_exists('app_clean_routes')) {
    /**
     * Peta: clean URL path (tanpa slash awal/akhir) => file PHP relatif terhadap root aplikasi.
     */
    function app_clean_routes(): array
    {
        return [
            ''                              => 'index.php',
            'publikasi'                     => 'publikasi.php',
            'galeri'                        => 'galeri.php',
            'berita'                        => 'berita.php',
            'login'                         => 'auth/login.php',
            'logout'                        => 'auth/logout.php',
            'kembali-pac'                   => 'auth/kembali_pac.php',
            'dashboard'                     => 'dashboard.php',
            'kader'                         => 'modules/kader/index.php',
            'kader/tambah'                  => 'modules/kader/tambah.php',
            'kader/edit'                    => 'modules/kader/edit.php',
            'kader/hapus'                   => 'modules/kader/hapus.php',
            'kader/export'                  => 'modules/kader/export_csv.php',
            'kader/cetak'                   => 'modules/kader/cetak_rekap.php',
            'banser'                        => 'modules/banser/index.php',
            'kaderisasi'                    => 'modules/kaderisasi/index.php',
            'admin/galeri'                  => 'modules/galeri/index.php',
            'admin/galeri/tambah'           => 'modules/galeri/tambah.php',
            'admin/galeri/edit'             => 'modules/galeri/edit.php',
            'admin/galeri/hapus'            => 'modules/galeri/hapus.php',
            'admin/galeri/toggle-slideshow' => 'modules/galeri/toggle_slideshow.php',
            'admin/publikasi'               => 'modules/publikasi/index.php',
            'admin/publikasi/tambah'        => 'modules/publikasi/tambah.php',
            'admin/publikasi/edit'          => 'modules/publikasi/edit.php',
            'admin/publikasi/hapus'         => 'modules/publikasi/hapus.php',
            'admin/users'                   => 'modules/users/index.php',
            'admin/users/masuk-ranting'     => 'modules/users/masuk_ranting.php',
            'admin/pengaturan'              => 'modules/pengaturan/index.php',
        ];
    }
}

if (!function_exists('app_php_to_clean_map')) {
    function app_php_to_clean_map(): array
    {
        static $reverse = null;
        if ($reverse === null) {
            $reverse = array_flip(app_clean_routes());
        }
        return $reverse;
    }
}

if (!function_exists('normalize_relative_route_path')) {
    /**
     * Menormalkan path relatif seperti "../kader/tambah.php" terhadap direktori skrip aktif.
     */
    function normalize_relative_route_path(string $rawPath, string $currentScriptDir = ''): string
    {
        $path = str_replace('\\', '/', trim($rawPath));
        if ($path === '') {
            return '';
        }

        if ($path[0] === '/') {
            $combined = ltrim($path, '/');
        } else {
            $baseDir  = trim(str_replace('\\', '/', $currentScriptDir), '/');
            $combined = $baseDir !== '' ? ($baseDir . '/' . $path) : $path;
        }

        $segments = explode('/', $combined);
        $resolved = [];
        foreach ($segments as $seg) {
            if ($seg === '' || $seg === '.') {
                continue;
            }
            if ($seg === '..') {
                array_pop($resolved);
                continue;
            }
            $resolved[] = $seg;
        }

        return implode('/', $resolved);
    }
}

if (!function_exists('php_path_to_clean_url')) {
    /**
     * Mengonversi path PHP internal (beserta query string & hash) menjadi Clean URL.
     * Mengembalikan null jika bukan rute PHP yang dipetakan (mis. file aset/eksternal).
     */
    function php_path_to_clean_url(string $href, string $currentScriptDir = ''): ?string
    {
        $trimmed = trim($href);
        if (
            $trimmed === ''
            || $trimmed[0] === '#'
            || preg_match('#^(?:https?:|mailto:|tel:|javascript:|data:|//)#i', $trimmed) === 1
        ) {
            return null;
        }

        $fragment = '';
        $hashPos  = strpos($trimmed, '#');
        if ($hashPos !== false) {
            $fragment = substr($trimmed, $hashPos);
            $trimmed  = substr($trimmed, 0, $hashPos);
        }

        $query = '';
        $qPos  = strpos($trimmed, '?');
        if ($qPos !== false) {
            $query   = substr($trimmed, $qPos + 1);
            $trimmed = substr($trimmed, 0, $qPos);
        }

        $normalized = normalize_relative_route_path($trimmed, $currentScriptDir);
        if ($normalized === '' || stripos($normalized, 'assets/') === 0) {
            return null;
        }

        // Khusus detail berita: berita.php?slug=... -> /berita/{slug}
        if ($normalized === 'berita.php' && $query !== '') {
            parse_str($query, $params);
            if (!empty($params['slug']) && is_string($params['slug']) && preg_match('/^[a-zA-Z0-9_-]+$/', $params['slug']) === 1) {
                $slug = $params['slug'];
                unset($params['slug']);
                $restQs = !empty($params) ? '?' . http_build_query($params) : '';
                return '/berita/' . rawurlencode($slug) . $restQs . $fragment;
            }
        }

        $map = app_php_to_clean_map();
        if (!isset($map[$normalized])) {
            return null;
        }

        $cleanSlug = $map[$normalized];
        $cleanPath = ($cleanSlug === '') ? '/' : '/' . $cleanSlug;
        return $cleanPath . ($query !== '' ? '?' . $query : '') . $fragment;
    }
}

if (!function_exists('rewrite_html_clean_urls')) {
    /**
     * Menulis ulang seluruh atribut href="..." dan action="..." internal pada output HTML
     * agar tidak pernah menampilkan ekstensi .php maupun folder internal /modules/.
     */
    function rewrite_html_clean_urls(string $html, string $currentScriptPath): string
    {
        if ($html === '') {
            return $html;
        }

        // Lewati output non-HTML (mis. export CSV, file biner, JSON)
        if (function_exists('headers_list')) {
            foreach (headers_list() as $hdr) {
                if (stripos($hdr, 'Content-Type:') === 0) {
                    if (stripos($hdr, 'text/html') === false) {
                        return $html;
                    }
                    break;
                }
            }
        }

        $scriptDir = dirname(str_replace('\\', '/', ltrim($currentScriptPath, '/')));
        if ($scriptDir === '.' || $scriptDir === '/') {
            $scriptDir = '';
        }

        $rewritten = preg_replace_callback(
            '/\b(href|action)\s*=\s*(["\'])([^"\']*)\2/i',
            static function (array $m) use ($scriptDir): string {
                $attr  = $m[1];
                $quote = $m[2];
                $raw   = html_entity_decode($m[3], ENT_QUOTES, 'UTF-8');

                $clean = php_path_to_clean_url($raw, $scriptDir);
                if ($clean === null) {
                    return $m[0];
                }

                return $attr . '=' . $quote . htmlspecialchars($clean, ENT_QUOTES, 'UTF-8') . $quote;
            },
            $html
        );

        return is_string($rewritten) ? $rewritten : $html;
    }
}
