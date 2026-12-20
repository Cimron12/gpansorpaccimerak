<?php
/**
 * Klien HTTP ringan (Pure PHP + cURL) untuk Supabase PostgREST & Supabase Storage.
 * Mendukung baik Secret API Key baru (sb_secret_...) maupun legacy service_role JWT key.
 * Hanya digunakan di sisi server — kunci rahasia tidak pernah dikirim ke browser.
 */
class SupabaseClient
{
    private string $url;
    private string $apiKey;
    private string $bucket;
    private int $timeout;

    public function __construct(string $url = '', string $apiKey = '', string $bucket = 'media', int $timeout = 15)
    {
        $this->url     = rtrim(trim($url), '/');
        $this->apiKey  = trim($apiKey);
        $this->bucket  = trim($bucket) !== '' ? trim($bucket) : 'media';
        $this->timeout = max(5, $timeout);
    }

    public static function loadLocalEnv(string $rootDir): void
    {
        static $loaded = false;
        if ($loaded) {
            return;
        }
        $loaded = true;

        foreach (['.env.local', '.env'] as $filename) {
            $path = rtrim($rootDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
            if (!is_file($path) || !is_readable($path)) {
                continue;
            }
            $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!is_array($lines)) {
                continue;
            }
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || $trimmed[0] === '#' || strpos($trimmed, '=') === false) {
                    continue;
                }
                [$key, $val] = explode('=', $trimmed, 2);
                $key = trim($key);
                $val = trim($val);
                if ($key === '' || preg_match('/^[A-Z0-9_]+$/', $key) !== 1) {
                    continue;
                }
                if (
                    strlen($val) >= 2
                    && (($val[0] === '"' && substr($val, -1) === '"') || ($val[0] === "'" && substr($val, -1) === "'"))
                ) {
                    $val = substr($val, 1, -1);
                }
                if (self::readEnv($key) === '') {
                    $_ENV[$key]    = $val;
                    $_SERVER[$key] = $val;
                    @putenv($key . '=' . $val);
                }
            }
        }
    }

    public static function readEnv(string $key): string
    {
        $val = getenv($key);
        if ($val !== false && trim((string)$val) !== '') {
            return trim((string)$val);
        }
        if (isset($_ENV[$key]) && trim((string)$_ENV[$key]) !== '') {
            return trim((string)$_ENV[$key]);
        }
        if (isset($_SERVER[$key]) && trim((string)$_SERVER[$key]) !== '') {
            return trim((string)$_SERVER[$key]);
        }
        return '';
    }

    public static function fromEnv(): self
    {
        $url = self::readEnv('SUPABASE_URL');
        $key = self::readEnv('SUPABASE_SECRET_KEY');
        if ($key === '') {
            $key = self::readEnv('SUPABASE_SERVICE_ROLE_KEY');
        }
        $bucket = self::readEnv('SUPABASE_STORAGE_BUCKET');
        if ($bucket === '') {
            $bucket = 'media';
        }
        return new self($url, $key, $bucket);
    }

    public function isConfigured(): bool
    {
        return $this->url !== '' && $this->apiKey !== '' && function_exists('curl_init');
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getBucket(): string
    {
        return $this->bucket;
    }

    private function isLegacyJwtKey(): bool
    {
        return substr_count($this->apiKey, '.') === 2 && stripos($this->apiKey, 'sb_secret_') !== 0;
    }

    private function buildAuthHeaders(bool $forceBearer = false): array
    {
        $headers = [
            'apikey: ' . $this->apiKey,
            'User-Agent: AnsorCimerak-PHP/1.0',
        ];
        if ($this->isLegacyJwtKey() || $forceBearer) {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }
        return $headers;
    }

    private function request(
        string $method,
        string $endpointPath,
        array $query = [],
        $body = null,
        array $extraHeaders = [],
        bool $isJsonBody = true,
        bool $forceBearer = false
    ): array {
        if (!$this->isConfigured()) {
            return [
                'ok'           => false,
                'status'       => 0,
                'data'         => null,
                'headers'      => [],
                'error'        => 'Konfigurasi Supabase belum lengkap atau cURL tidak aktif.',
                'error_code'   => null,
                'error_detail' => null,
            ];
        }

        $url = $this->url . '/' . ltrim($endpointPath, '/');
        if (!empty($query)) {
            $qs  = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
            $url .= (strpos($url, '?') === false ? '?' : '&') . $qs;
        }

        $headers = array_merge($this->buildAuthHeaders($forceBearer), $extraHeaders);
        $rawBody = null;

        if ($body !== null) {
            if ($isJsonBody) {
                $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
                if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
                    $jsonFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
                }
                $rawBody = json_encode($body, $jsonFlags);
                if ($rawBody === false) {
                    return [
                        'ok'           => false,
                        'status'       => 0,
                        'data'         => null,
                        'headers'      => [],
                        'error'        => 'Gagal menyusun payload JSON ke Supabase.',
                        'error_code'   => null,
                        'error_detail' => null,
                    ];
                }
                $headers[] = 'Content-Type: application/json';
            } else {
                $rawBody = (string)$body;
            }
        }

        $respHeaders = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$respHeaders): int {
                $len   = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            },
        ]);

        if ($rawBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
        }

        $raw      = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            error_log('[ansor-cimerak][supabase] cURL error: ' . $curlErr);
            return [
                'ok'           => false,
                'status'       => 0,
                'data'         => null,
                'headers'      => $respHeaders,
                'error'        => 'Gagal terhubung ke Supabase: ' . ($curlErr ?: 'Koneksi terputus'),
                'error_code'   => null,
                'error_detail' => null,
            ];
        }

        $decoded = null;
        $trimmed = trim((string)$raw);
        if ($trimmed !== '') {
            $tmp = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $decoded = $tmp;
            }
        }

        $ok = ($httpCode >= 200 && $httpCode < 300);
        if (!$ok) {
            $errMsg    = is_array($decoded) ? (string)($decoded['message'] ?? $decoded['error'] ?? $decoded['msg'] ?? ('HTTP ' . $httpCode)) : ('HTTP ' . $httpCode);
            $errCode   = is_array($decoded) ? ($decoded['code'] ?? null) : null;
            $errDetail = is_array($decoded) ? ($decoded['details'] ?? null) : null;
            error_log('[ansor-cimerak][supabase] HTTP ' . $httpCode . ' ' . $method . ' ' . $endpointPath . ': ' . $errMsg);
            return [
                'ok'           => false,
                'status'       => $httpCode,
                'data'         => $decoded,
                'headers'      => $respHeaders,
                'error'        => $errMsg,
                'error_code'   => $errCode !== null ? (string)$errCode : null,
                'error_detail' => $errDetail !== null ? (string)$errDetail : null,
            ];
        }

        return [
            'ok'           => true,
            'status'       => $httpCode,
            'data'         => $decoded,
            'headers'      => $respHeaders,
            'error'        => null,
            'error_code'   => null,
            'error_detail' => null,
        ];
    }

    public function select(string $table, array $query = [], array $extraHeaders = []): array
    {
        return $this->request('GET', 'rest/v1/' . rawurlencode($table), $query, null, $extraHeaders);
    }

    /**
     * Mengambil seluruh baris dari tabel dengan paginasi otomatis (aman untuk >1000 baris).
     */
    public function selectAll(string $table, array $query = [], int $batchSize = 1000): array
    {
        $all    = [];
        $offset = 0;

        while (true) {
            $rangeEnd = $offset + $batchSize - 1;
            $res = $this->select($table, $query, [
                'Range-Unit: items',
                'Range: ' . $offset . '-' . $rangeEnd,
            ]);

            if (!$res['ok'] || !is_array($res['data'])) {
                return $offset === 0 ? $res : ['ok' => true, 'status' => 200, 'data' => $all, 'error' => null];
            }

            $chunk = $res['data'];
            foreach ($chunk as $row) {
                $all[] = $row;
            }

            if (count($chunk) < $batchSize) {
                break;
            }
            $offset += $batchSize;
        }

        return [
            'ok'     => true,
            'status' => 200,
            'data'   => $all,
            'error'  => null,
        ];
    }

    public function insert(string $table, array $row, bool $upsert = false, ?string $onConflict = null): array
    {
        $prefer = ['return=representation'];
        if ($upsert) {
            $prefer[] = 'resolution=merge-duplicates';
        }
        $query = [];
        if ($upsert && $onConflict !== null && $onConflict !== '') {
            $query['on_conflict'] = $onConflict;
        }
        return $this->request(
            'POST',
            'rest/v1/' . rawurlencode($table),
            $query,
            $row,
            ['Prefer: ' . implode(',', $prefer)]
        );
    }

    public function update(string $table, array $filters, array $patch): array
    {
        return $this->request(
            'PATCH',
            'rest/v1/' . rawurlencode($table),
            $filters,
            $patch,
            ['Prefer: return=representation']
        );
    }

    public function delete(string $table, array $filters): array
    {
        return $this->request(
            'DELETE',
            'rest/v1/' . rawurlencode($table),
            $filters,
            null,
            ['Prefer: return=representation']
        );
    }

    public function encodeObjectPath(string $objectPath): string
    {
        $parts = array_filter(explode('/', ltrim($objectPath, '/')), static function (string $seg): bool {
            return $seg !== '';
        });
        return implode('/', array_map('rawurlencode', $parts));
    }

    public function getPublicStorageUrl(string $objectPath): string
    {
        return $this->url . '/storage/v1/object/public/' . rawurlencode($this->bucket) . '/' . $this->encodeObjectPath($objectPath);
    }

    public function extractStoragePathFromUrl(string $url): ?string
    {
        if ($this->url === '' || $url === '') {
            return null;
        }
        $prefix = $this->url . '/storage/v1/object/public/' . rawurlencode($this->bucket) . '/';
        if (strpos($url, $prefix) !== 0) {
            return null;
        }
        $rel = substr($url, strlen($prefix));
        if ($rel === '' || strpos($rel, '..') !== false) {
            return null;
        }
        return rawurldecode($rel);
    }

    public function uploadStorageObject(string $objectPath, string $localFilePath, string $mimeType): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'public_url' => null, 'object_path' => null, 'error' => 'Supabase belum dikonfigurasi.'];
        }
        if (!is_file($localFilePath)) {
            return ['ok' => false, 'public_url' => null, 'object_path' => null, 'error' => 'File sementara tidak ditemukan.'];
        }
        $bytes = @file_get_contents($localFilePath);
        if ($bytes === false) {
            return ['ok' => false, 'public_url' => null, 'object_path' => null, 'error' => 'Gagal membaca file untuk diunggah.'];
        }

        $endpoint = 'storage/v1/object/' . rawurlencode($this->bucket) . '/' . $this->encodeObjectPath($objectPath);
        $headers  = [
            'Content-Type: ' . $mimeType,
            'x-upsert: true',
            'Cache-Control: public, max-age=31536000',
        ];

        $res = $this->request('POST', $endpoint, [], $bytes, $headers, false, false);
        if (!$res['ok'] && !$this->isLegacyJwtKey() && in_array($res['status'], [400, 401, 403], true)) {
            $res = $this->request('POST', $endpoint, [], $bytes, $headers, false, true);
        }

        if (!$res['ok']) {
            return [
                'ok'          => false,
                'public_url'  => null,
                'object_path' => null,
                'error'       => 'Gagal mengunggah gambar ke Supabase Storage: ' . ($res['error'] ?? 'Unknown error'),
            ];
        }

        return [
            'ok'          => true,
            'public_url'  => $this->getPublicStorageUrl($objectPath),
            'object_path' => ltrim($objectPath, '/'),
            'error'       => null,
        ];
    }

    public function deleteStorageObject(string $objectPath): bool
    {
        if (!$this->isConfigured() || trim($objectPath) === '') {
            return false;
        }
        $endpoint = 'storage/v1/object/' . rawurlencode($this->bucket) . '/' . $this->encodeObjectPath($objectPath);
        $res      = $this->request('DELETE', $endpoint, [], null, [], false, false);
        if (!$res['ok'] && !$this->isLegacyJwtKey() && in_array($res['status'], [400, 401, 403], true)) {
            $res = $this->request('DELETE', $endpoint, [], null, [], false, true);
        }
        return $res['ok'];
    }
}
