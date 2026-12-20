<?php
/**
 * Penyimpanan lokal berbasis file JSON (Pure PHP, tanpa MySQL & tanpa ekstensi tambahan).
 * Aman untuk lingkungan XAMPP yang hanya menjalankan Apache.
 * Menggunakan flock() untuk menjaga konsistensi data saat operasi tulis.
 */
class LocalStore
{
    private string $dir;
    private static array $initializedDirs = [];

    public function __construct(?string $dir = null)
    {
        $this->dir = rtrim($dir ?? (__DIR__ . '/../storage/db'), '/\\');
        $this->ensureInitialized();
    }

    private function tablePath(string $table): string
    {
        return $this->dir . DIRECTORY_SEPARATOR . $table . '.json';
    }

    private function ensureInitialized(): void
    {
        if (!empty(self::$initializedDirs[$this->dir])) {
            return;
        }

        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0755, true);
        }

        $desaFile      = $this->tablePath('desa');
        $usersFile     = $this->tablePath('users');
        $kaderFile     = $this->tablePath('kader');
        $publikasiFile = $this->tablePath('publikasi');
        $galeriFile    = $this->tablePath('galeri');
        $settingsFile  = $this->tablePath('settings');

        $daftarDesa = [
            1  => 'Batumalang',
            2  => 'Cimerak',
            3  => 'Ciparanti',
            4  => 'Kertaharja',
            5  => 'Kertamukti',
            6  => 'Legokjawa',
            7  => 'Limusgede',
            8  => 'Masawah',
            9  => 'Mekarsari',
            10 => 'Sindangsari',
            11 => 'Sukajaya',
        ];

        if (!is_file($desaFile)) {
            $rows = [];
            foreach ($daftarDesa as $id => $nama) {
                $rows[] = [
                    'id_desa'   => $id,
                    'nama_desa' => $nama,
                ];
            }
            $this->writeInitialTable('desa', ['next_id' => count($rows) + 1, 'rows' => $rows]);
        }

        if (!is_file($usersFile)) {
            $pacHash     = password_hash('ansor1234', PASSWORD_DEFAULT);
            $rantingHash = password_hash('ranting123', PASSWORD_DEFAULT);

            $users = [
                [
                    'id_user'      => 1,
                    'username'     => 'admin_pac',
                    'password'     => $pacHash,
                    'nama_lengkap' => 'Admin PAC GP Ansor Cimerak',
                    'role'         => 'pac',
                    'id_desa'      => null,
                    'created_at'   => date('Y-m-d H:i:s'),
                ],
            ];

            $nextUserId = 2;
            foreach ($daftarDesa as $idDesa => $namaDesa) {
                $slugDesa = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '', $namaDesa));
                $users[] = [
                    'id_user'      => $nextUserId++,
                    'username'     => 'ranting_' . $slugDesa,
                    'password'     => $rantingHash,
                    'nama_lengkap' => 'Admin Ranting ' . $namaDesa,
                    'role'         => 'ranting',
                    'id_desa'      => $idDesa,
                    'created_at'   => date('Y-m-d H:i:s'),
                ];
            }

            $this->writeInitialTable('users', ['next_id' => $nextUserId, 'rows' => $users]);
        }

        if (!is_file($kaderFile)) {
            $this->writeInitialTable('kader', ['next_id' => 1, 'rows' => []]);
        }

        if (!is_file($publikasiFile)) {
            $this->writeInitialTable('publikasi', ['next_id' => 1, 'rows' => []]);
        }

        if (!is_file($galeriFile)) {
            $this->writeInitialTable('galeri', ['next_id' => 1, 'rows' => []]);
        }

        if (!is_file($settingsFile)) {
            $this->writeInitialTable('settings', [
                'next_id' => 1,
                'rows'    => [$this->defaultSettings()],
            ]);
        }

        self::$initializedDirs[$this->dir] = true;
    }

    private function writeInitialTable(string $table, array $payload): void
    {
        $path = $this->tablePath($table);
        $fp   = @fopen($path, 'c+');
        if (!$fp) {
            return;
        }
        if (flock($fp, LOCK_EX)) {
            $stat = fstat($fp);
            if (!$stat || (int)$stat['size'] === 0) {
                $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, $json !== false ? $json : '{"next_id":1,"rows":[]}');
                fflush($fp);
            }
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }

    private function readTable(string $table): array
    {
        $path = $this->tablePath($table);
        if (!is_file($path)) {
            return ['next_id' => 1, 'rows' => []];
        }

        $fp = @fopen($path, 'r');
        if (!$fp) {
            return ['next_id' => 1, 'rows' => []];
        }

        $content = '';
        if (flock($fp, LOCK_SH)) {
            $content = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);

        $decoded = json_decode((string)$content, true);
        if (!is_array($decoded) || !isset($decoded['rows']) || !is_array($decoded['rows'])) {
            return ['next_id' => 1, 'rows' => []];
        }

        return [
            'next_id' => max(1, (int)($decoded['next_id'] ?? (count($decoded['rows']) + 1))),
            'rows'    => $decoded['rows'],
        ];
    }

    /**
     * Transaksi baca-ubah-tulis aman dengan exclusive lock.
     * Callback menerima &$data (['next_id', 'rows']) dan mengembalikan ['save' => bool, 'result' => mixed].
     */
    private function mutateTable(string $table, callable $callback)
    {
        $path = $this->tablePath($table);
        $fp   = @fopen($path, 'c+');
        if (!$fp) {
            error_log('[ansor-cimerak] Tidak dapat membuka file penyimpanan: ' . $path);
            return null;
        }

        $result = null;
        if (flock($fp, LOCK_EX)) {
            rewind($fp);
            $content = stream_get_contents($fp);
            $decoded = json_decode((string)$content, true);
            if (!is_array($decoded) || !isset($decoded['rows']) || !is_array($decoded['rows'])) {
                $decoded = ['next_id' => 1, 'rows' => []];
            } else {
                $decoded['next_id'] = max(1, (int)($decoded['next_id'] ?? (count($decoded['rows']) + 1)));
            }

            $outcome = $callback($decoded);
            $shouldSave = is_array($outcome) ? (bool)($outcome['save'] ?? false) : false;
            $result     = is_array($outcome) ? ($outcome['result'] ?? null) : $outcome;

            if ($shouldSave) {
                $jsonFlags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE;
                if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
                    $jsonFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
                }
                $json = json_encode($decoded, $jsonFlags);
                if ($json !== false) {
                    ftruncate($fp, 0);
                    rewind($fp);
                    fwrite($fp, $json);
                    fflush($fp);
                } else {
                    error_log('[ansor-cimerak] Gagal encode JSON untuk tabel: ' . $table);
                    $result = null;
                }
            }
            flock($fp, LOCK_UN);
        }
        fclose($fp);

        return $result;
    }

    private function strContainsInsensitive(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }
        if (function_exists('mb_stripos')) {
            return mb_stripos($haystack, $needle, 0, 'UTF-8') !== false;
        }
        return stripos($haystack, $needle) !== false;
    }

    // ==================== DESA ====================

    public function getAllDesa(): array
    {
        $rows = $this->readTable('desa')['rows'];
        usort($rows, static function (array $a, array $b): int {
            return strcasecmp((string)($a['nama_desa'] ?? ''), (string)($b['nama_desa'] ?? ''));
        });
        return $rows;
    }

    public function getDesaMap(): array
    {
        $map = [];
        foreach ($this->readTable('desa')['rows'] as $d) {
            $map[(int)$d['id_desa']] = (string)$d['nama_desa'];
        }
        return $map;
    }

    public function countDesa(): int
    {
        return count($this->readTable('desa')['rows']);
    }

    // ==================== USERS ====================

    public function findUserByUsername(string $username): ?array
    {
        $desaMap = $this->getDesaMap();
        foreach ($this->readTable('users')['rows'] as $u) {
            if (strcasecmp((string)($u['username'] ?? ''), $username) === 0) {
                $idDesa = isset($u['id_desa']) && $u['id_desa'] !== null ? (int)$u['id_desa'] : null;
                $u['id_desa']   = $idDesa;
                $u['nama_desa'] = $idDesa !== null ? ($desaMap[$idDesa] ?? null) : null;
                return $u;
            }
        }
        return null;
    }

    public function findUserById(int $idUser, ?string $requiredRole = null): ?array
    {
        $desaMap = $this->getDesaMap();
        foreach ($this->readTable('users')['rows'] as $u) {
            if ((int)($u['id_user'] ?? 0) === $idUser) {
                if ($requiredRole !== null && ($u['role'] ?? '') !== $requiredRole) {
                    return null;
                }
                $idDesa = isset($u['id_desa']) && $u['id_desa'] !== null ? (int)$u['id_desa'] : null;
                $u['id_desa']   = $idDesa;
                $u['nama_desa'] = $idDesa !== null ? ($desaMap[$idDesa] ?? null) : null;
                return $u;
            }
        }
        return null;
    }

    public function getUserMap(): array
    {
        $map = [];
        foreach ($this->readTable('users')['rows'] as $u) {
            $map[(int)$u['id_user']] = (string)($u['nama_lengkap'] ?? 'Admin PAC');
        }
        return $map;
    }

    public function getRantingUsersWithStats(): array
    {
        $desaMap = $this->getDesaMap();

        // Hitung kader per desa dalam 1 kali baca
        $kaderPerDesa = [];
        foreach ($this->readTable('kader')['rows'] as $k) {
            $dId = (int)($k['id_desa'] ?? 0);
            $kaderPerDesa[$dId] = ($kaderPerDesa[$dId] ?? 0) + 1;
        }

        $result = [];
        foreach ($this->readTable('users')['rows'] as $u) {
            if (($u['role'] ?? '') !== 'ranting') {
                continue;
            }
            $idDesa = isset($u['id_desa']) && $u['id_desa'] !== null ? (int)$u['id_desa'] : null;
            $result[] = [
                'id_user'      => (int)$u['id_user'],
                'username'     => (string)$u['username'],
                'nama_lengkap' => (string)$u['nama_lengkap'],
                'id_desa'      => $idDesa,
                'nama_desa'    => $idDesa !== null ? ($desaMap[$idDesa] ?? '-') : '-',
                'total_kader'  => $idDesa !== null ? (int)($kaderPerDesa[$idDesa] ?? 0) : 0,
            ];
        }

        usort($result, static function (array $a, array $b): int {
            return strcasecmp($a['nama_desa'], $b['nama_desa']);
        });

        return $result;
    }

    public function updateUserPassword(int $idUser, string $passwordHash, ?string $requiredRole = null): bool
    {
        $updated = $this->mutateTable('users', static function (array &$data) use ($idUser, $passwordHash, $requiredRole): array {
            foreach ($data['rows'] as &$u) {
                if ((int)($u['id_user'] ?? 0) === $idUser) {
                    if ($requiredRole !== null && ($u['role'] ?? '') !== $requiredRole) {
                        return ['save' => false, 'result' => false];
                    }
                    $u['password'] = $passwordHash;
                    return ['save' => true, 'result' => true];
                }
            }
            unset($u);
            return ['save' => false, 'result' => false];
        });

        return $updated === true;
    }

    // ==================== KADER ====================

    public function getKaderStats(?int $idDesa = null, bool $onlyActive = false): array
    {
        $stats = [
            'total_kader'  => 0,
            'total_aktif'  => 0,
            'total_ansor'  => 0,
            'total_banser' => 0,
            'total_mds'    => 0,
        ];

        foreach ($this->readTable('kader')['rows'] as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            $isActive = ($k['status_aktif'] ?? 'Aktif') === 'Aktif';
            if ($onlyActive && !$isActive) {
                continue;
            }

            $stats['total_kader']++;
            if ($isActive) {
                $stats['total_aktif']++;
            }

            $satuan = $k['satuan'] ?? '';
            if ($satuan === 'Ansor') {
                $stats['total_ansor']++;
            } elseif ($satuan === 'Banser') {
                $stats['total_banser']++;
            } elseif ($satuan === 'MDS Rijalul Ansor') {
                $stats['total_mds']++;
            }
        }

        return $stats;
    }

    public function getKaderSebaranDesa(bool $onlyActive = true): array
    {
        $desaList = $this->getAllDesa();
        $map = [];
        foreach ($desaList as $d) {
            $id = (int)$d['id_desa'];
            $map[$id] = [
                'id_desa'       => $id,
                'nama_desa'     => (string)$d['nama_desa'],
                'total'         => 0,
                'aktif'         => 0,
                'ansor'         => 0,
                'banser'        => 0,
                'mds'           => 0,
                'terkaderisasi' => 0,
            ];
        }

        foreach ($this->readTable('kader')['rows'] as $k) {
            $idDesa   = (int)($k['id_desa'] ?? 0);
            $isActive = ($k['status_aktif'] ?? 'Aktif') === 'Aktif';
            if ($onlyActive && !$isActive) {
                continue;
            }
            if (!isset($map[$idDesa])) {
                continue;
            }

            $map[$idDesa]['total']++;
            if ($isActive) {
                $map[$idDesa]['aktif']++;
            }

            $satuan = (string)($k['satuan'] ?? '');
            if ($satuan === 'Ansor') {
                $map[$idDesa]['ansor']++;
            } elseif ($satuan === 'Banser') {
                $map[$idDesa]['banser']++;
            } elseif ($satuan === 'MDS Rijalul Ansor') {
                $map[$idDesa]['mds']++;
            }

            $jenjang = (string)($k['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
            if ($jenjang !== '' && $jenjang !== 'Belum Kaderisasi') {
                $map[$idDesa]['terkaderisasi']++;
            }
        }

        return array_values($map);
    }

    public function getKaderJenjangStats(?int $idDesa = null, bool $onlyActive = true): array
    {
        $counts = [
            'PKD'              => 0,
            'Diklatsar'        => 0,
            'PKL'              => 0,
            'Susbalan'         => 0,
            'PKN'              => 0,
            'Susbanpim'        => 0,
            'Belum Kaderisasi' => 0,
        ];
        $totalTerkaderisasi = 0;

        foreach ($this->readTable('kader')['rows'] as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            $isActive = ($k['status_aktif'] ?? 'Aktif') === 'Aktif';
            if ($onlyActive && !$isActive) {
                continue;
            }

            $j = (string)($k['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
            if (array_key_exists($j, $counts)) {
                $counts[$j]++;
            } else {
                $counts['Belum Kaderisasi']++;
            }

            if ($j !== '' && $j !== 'Belum Kaderisasi') {
                $totalTerkaderisasi++;
            }
        }

        return [
            'jenjang'             => $counts,
            'total_terkaderisasi' => $totalTerkaderisasi,
        ];
    }

    public function getAllKaderForExport(array $filters = []): array
    {
        $res = $this->searchKader($filters, 1, 100000);
        return $res['rows'];
    }

    public function searchKader(array $filters, int $page = 1, int $perPage = 20): array
    {
        $desaMap           = $this->getDesaMap();
        $filterDesa        = (int)($filters['id_desa'] ?? 0);
        $filterSat         = (string)($filters['satuan'] ?? '');
        $filterJenjang     = (string)($filters['jenjang'] ?? '');
        $filterTahunRaw    = trim((string)($filters['tahun_kaderisasi'] ?? ''));
        $filterTempat      = trim((string)($filters['tempat_kaderisasi'] ?? ''));
        $hanyaTerkader     = !empty($filters['hanya_terkaderisasi']);
        $cari              = trim((string)($filters['cari'] ?? ''));

        $matched = [];
        foreach ($this->readTable('kader')['rows'] as $k) {
            if ($filterDesa > 0 && (int)($k['id_desa'] ?? 0) !== $filterDesa) {
                continue;
            }
            if ($filterSat !== '' && ($k['satuan'] ?? '') !== $filterSat) {
                continue;
            }
            $jenjangRow = (string)($k['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
            if ($hanyaTerkader && ($jenjangRow === '' || $jenjangRow === 'Belum Kaderisasi')) {
                continue;
            }
            if ($filterJenjang !== '' && $jenjangRow !== $filterJenjang) {
                continue;
            }
            if ($filterTahunRaw !== '') {
                $tahunRow = isset($k['tahun_kaderisasi']) && $k['tahun_kaderisasi'] !== null && $k['tahun_kaderisasi'] !== ''
                    ? (int)$k['tahun_kaderisasi']
                    : 0;
                if ($filterTahunRaw === 'empty') {
                    if ($tahunRow !== 0) {
                        continue;
                    }
                } elseif ((int)$filterTahunRaw !== $tahunRow) {
                    continue;
                }
            }
            $tempatRow = trim((string)($k['tempat_kaderisasi'] ?? ''));
            if ($filterTempat !== '') {
                if ($filterTempat === '__empty__') {
                    if ($tempatRow !== '') {
                        continue;
                    }
                } elseif (!$this->strContainsInsensitive($tempatRow, $filterTempat)) {
                    continue;
                }
            }
            if ($cari !== '') {
                $hit = $this->strContainsInsensitive((string)($k['nama_lengkap'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($k['nik'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($k['nia'] ?? ''), $cari)
                    || $this->strContainsInsensitive($tempatRow, $cari);
                if (!$hit) {
                    continue;
                }
            }

            $k['nama_desa']         = $desaMap[(int)($k['id_desa'] ?? 0)] ?? '-';
            $k['tempat_kaderisasi'] = $tempatRow;
            $matched[] = $k;
        }

        // Urutkan dari yang terbaru (created_at DESC, lalu id_kader DESC)
        usort($matched, static function (array $a, array $b): int {
            $cmp = strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int)($b['id_kader'] ?? 0) <=> (int)($a['id_kader'] ?? 0);
        });

        $total      = count($matched);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        return [
            'rows'        => array_slice($matched, $offset, $perPage),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
            'offset'      => $offset,
        ];
    }

    public function getKaderisasiYears(?int $idDesa = null, ?string $satuan = null): array
    {
        $years = [];
        foreach ($this->readTable('kader')['rows'] as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            if ($satuan !== null && $satuan !== '' && ($k['satuan'] ?? '') !== $satuan) {
                continue;
            }
            $tahun = isset($k['tahun_kaderisasi']) ? (int)$k['tahun_kaderisasi'] : 0;
            if ($tahun > 0) {
                $years[$tahun] = $tahun;
            }
        }
        $list = array_values($years);
        rsort($list, SORT_NUMERIC);
        return $list;
    }

    public function getKaderisasiPlaces(?int $idDesa = null, ?string $satuan = null): array
    {
        $places = [];
        foreach ($this->readTable('kader')['rows'] as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            if ($satuan !== null && $satuan !== '' && ($k['satuan'] ?? '') !== $satuan) {
                continue;
            }
            $tempat = trim((string)($k['tempat_kaderisasi'] ?? ''));
            if ($tempat !== '') {
                $key = strtolower($tempat);
                if (!isset($places[$key])) {
                    $places[$key] = $tempat;
                }
            }
        }
        $list = array_values($places);
        usort($list, 'strcasecmp');
        return $list;
    }

    public function getKaderisasiGroups(?int $idDesa = null, ?string $satuan = null): array
    {
        $groups = [];
        foreach ($this->readTable('kader')['rows'] as $k) {
            if ($idDesa !== null && (int)($k['id_desa'] ?? 0) !== $idDesa) {
                continue;
            }
            if ($satuan !== null && $satuan !== '' && ($k['satuan'] ?? '') !== $satuan) {
                continue;
            }
            $jenjang = (string)($k['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
            if ($jenjang === '' || $jenjang === 'Belum Kaderisasi') {
                continue;
            }

            $tahun  = isset($k['tahun_kaderisasi']) && $k['tahun_kaderisasi'] !== null && $k['tahun_kaderisasi'] !== ''
                ? (int)$k['tahun_kaderisasi']
                : 0;
            $tempat = trim((string)($k['tempat_kaderisasi'] ?? ''));
            $key    = $tahun . '|' . $jenjang . '|' . strtolower($tempat);

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'tahun'   => $tahun,
                    'jenjang' => $jenjang,
                    'tempat'  => $tempat,
                    'total'   => 0,
                    'ansor'   => 0,
                    'banser'  => 0,
                    'mds'     => 0,
                ];
            }

            $groups[$key]['total']++;
            $sat = (string)($k['satuan'] ?? '');
            if ($sat === 'Ansor') {
                $groups[$key]['ansor']++;
            } elseif ($sat === 'Banser') {
                $groups[$key]['banser']++;
            } elseif ($sat === 'MDS Rijalul Ansor') {
                $groups[$key]['mds']++;
            }
        }

        $list = array_values($groups);
        usort($list, static function (array $a, array $b): int {
            if ($a['tahun'] !== $b['tahun']) {
                return $b['tahun'] <=> $a['tahun'];
            }
            if ($a['total'] !== $b['total']) {
                return $b['total'] <=> $a['total'];
            }
            return strcasecmp($a['jenjang'] . $a['tempat'], $b['jenjang'] . $b['tempat']);
        });

        return $list;
    }

    public function findKaderById(int $idKader): ?array
    {
        foreach ($this->readTable('kader')['rows'] as $k) {
            if ((int)($k['id_kader'] ?? 0) === $idKader) {
                return $k;
            }
        }
        return null;
    }

    public function insertKader(array $payload): array
    {
        $res = $this->mutateTable('kader', static function (array &$data) use ($payload): array {
            $nik = (string)($payload['nik'] ?? '');
            $nia = $payload['nia'] !== null && $payload['nia'] !== '' ? (string)$payload['nia'] : null;

            foreach ($data['rows'] as $existing) {
                if ((string)($existing['nik'] ?? '') === $nik) {
                    return ['save' => false, 'result' => ['ok' => false, 'code' => 'duplicate', 'error' => 'NIK tersebut sudah terdaftar di sistem.']];
                }
                if ($nia !== null && (string)($existing['nia'] ?? '') === $nia) {
                    return ['save' => false, 'result' => ['ok' => false, 'code' => 'duplicate', 'error' => 'NIA tersebut sudah terdaftar di sistem.']];
                }
            }

            $newId = $data['next_id']++;
            $row = [
                'id_kader'            => $newId,
                'nia'                 => $nia,
                'nik'                 => $nik,
                'nama_lengkap'        => (string)$payload['nama_lengkap'],
                'tempat_lahir'        => (string)$payload['tempat_lahir'],
                'tanggal_lahir'       => (string)$payload['tanggal_lahir'],
                'no_wa'               => (string)$payload['no_wa'],
                'dusun_alamat'        => (string)$payload['dusun_alamat'],
                'pendidikan_terakhir' => (string)$payload['pendidikan_terakhir'],
                'pekerjaan'           => (string)$payload['pekerjaan'],
                'id_desa'             => (int)$payload['id_desa'],
                'satuan'              => (string)$payload['satuan'],
                'jenjang_kaderisasi'  => (string)$payload['jenjang_kaderisasi'],
                'tahun_kaderisasi'    => $payload['tahun_kaderisasi'] !== null ? (int)$payload['tahun_kaderisasi'] : null,
                'tempat_kaderisasi'   => trim((string)($payload['tempat_kaderisasi'] ?? '')),
                'status_aktif'        => (string)($payload['status_aktif'] ?? 'Aktif'),
                'diinput_oleh'        => (int)$payload['diinput_oleh'],
                'created_at'          => date('Y-m-d H:i:s'),
            ];

            $data['rows'][] = $row;
            return ['save' => true, 'result' => ['ok' => true, 'id' => $newId, 'error' => null]];
        });

        return is_array($res) ? $res : ['ok' => false, 'code' => 'io', 'error' => 'Gagal menyimpan data kader ke penyimpanan lokal.'];
    }

    public function updateKader(int $idKader, array $payload, ?int $restrictDesaId = null): array
    {
        $res = $this->mutateTable('kader', static function (array &$data) use ($idKader, $payload, $restrictDesaId): array {
            $targetIndex = null;
            $nik = (string)($payload['nik'] ?? '');
            $nia = $payload['nia'] !== null && $payload['nia'] !== '' ? (string)$payload['nia'] : null;

            foreach ($data['rows'] as $idx => $existing) {
                $existingId = (int)($existing['id_kader'] ?? 0);
                if ($existingId === $idKader) {
                    if ($restrictDesaId !== null && (int)($existing['id_desa'] ?? 0) !== $restrictDesaId) {
                        return ['save' => false, 'result' => ['ok' => false, 'code' => 'forbidden', 'error' => 'Anda tidak memiliki akses ke data kader ini.']];
                    }
                    $targetIndex = $idx;
                    continue;
                }

                if ((string)($existing['nik'] ?? '') === $nik) {
                    return ['save' => false, 'result' => ['ok' => false, 'code' => 'duplicate', 'error' => 'NIK tersebut sudah digunakan oleh kader lain.']];
                }
                if ($nia !== null && (string)($existing['nia'] ?? '') === $nia) {
                    return ['save' => false, 'result' => ['ok' => false, 'code' => 'duplicate', 'error' => 'NIA tersebut sudah digunakan oleh kader lain.']];
                }
            }

            if ($targetIndex === null) {
                return ['save' => false, 'result' => ['ok' => false, 'code' => 'not_found', 'error' => 'Data kader tidak ditemukan.']];
            }

            $current = $data['rows'][$targetIndex];
            $data['rows'][$targetIndex] = [
                'id_kader'            => $idKader,
                'nia'                 => $nia,
                'nik'                 => $nik,
                'nama_lengkap'        => (string)$payload['nama_lengkap'],
                'tempat_lahir'        => (string)$payload['tempat_lahir'],
                'tanggal_lahir'       => (string)$payload['tanggal_lahir'],
                'no_wa'               => (string)$payload['no_wa'],
                'dusun_alamat'        => (string)$payload['dusun_alamat'],
                'pendidikan_terakhir' => (string)$payload['pendidikan_terakhir'],
                'pekerjaan'           => (string)$payload['pekerjaan'],
                'id_desa'             => (int)$payload['id_desa'],
                'satuan'              => (string)$payload['satuan'],
                'jenjang_kaderisasi'  => (string)$payload['jenjang_kaderisasi'],
                'tahun_kaderisasi'    => $payload['tahun_kaderisasi'] !== null ? (int)$payload['tahun_kaderisasi'] : null,
                'tempat_kaderisasi'   => trim((string)($payload['tempat_kaderisasi'] ?? '')),
                'status_aktif'        => (string)$payload['status_aktif'],
                'diinput_oleh'        => (int)($current['diinput_oleh'] ?? 0),
                'created_at'          => (string)($current['created_at'] ?? date('Y-m-d H:i:s')),
                'updated_at'          => date('Y-m-d H:i:s'),
            ];

            return ['save' => true, 'result' => ['ok' => true, 'error' => null]];
        });

        return is_array($res) ? $res : ['ok' => false, 'code' => 'io', 'error' => 'Gagal memperbarui data kader.'];
    }

    public function deleteKader(int $idKader, ?int $restrictDesaId = null): bool
    {
        $deleted = $this->mutateTable('kader', static function (array &$data) use ($idKader, $restrictDesaId): array {
            foreach ($data['rows'] as $idx => $existing) {
                if ((int)($existing['id_kader'] ?? 0) === $idKader) {
                    if ($restrictDesaId !== null && (int)($existing['id_desa'] ?? 0) !== $restrictDesaId) {
                        return ['save' => false, 'result' => false];
                    }
                    array_splice($data['rows'], $idx, 1);
                    return ['save' => true, 'result' => true];
                }
            }
            return ['save' => false, 'result' => false];
        });

        return $deleted === true;
    }

    // ==================== PUBLIKASI ====================

    public function getPublikasiList(int $page = 1, int $perPage = 15): array
    {
        $userMap = $this->getUserMap();
        $rows    = $this->readTable('publikasi')['rows'];

        foreach ($rows as &$row) {
            $row['penulis'] = $userMap[(int)($row['penulis_id'] ?? 0)] ?? 'Admin PAC';
        }
        unset($row);

        usort($rows, static function (array $a, array $b): int {
            $cmp = strcmp((string)($b['tanggal_publish'] ?? ''), (string)($a['tanggal_publish'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int)($b['id_berita'] ?? 0) <=> (int)($a['id_berita'] ?? 0);
        });

        $total      = count($rows);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        return [
            'rows'        => array_slice($rows, $offset, $perPage),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
            'offset'      => $offset,
        ];
    }

    public function searchPublikasi(array $filters = [], int $page = 1, int $perPage = 9): array
    {
        $userMap   = $this->getUserMap();
        $kategori  = trim((string)($filters['kategori'] ?? ''));
        $cari      = trim((string)($filters['cari'] ?? ''));

        $matched = [];
        foreach ($this->readTable('publikasi')['rows'] as $row) {
            if ($kategori !== '' && (string)($row['kategori'] ?? '') !== $kategori) {
                continue;
            }
            if ($cari !== '') {
                $hit = $this->strContainsInsensitive((string)($row['judul'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($row['isi_berita'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($row['kategori'] ?? ''), $cari);
                if (!$hit) {
                    continue;
                }
            }
            $row['penulis'] = $userMap[(int)($row['penulis_id'] ?? 0)] ?? 'Admin PAC';
            $matched[] = $row;
        }

        usort($matched, static function (array $a, array $b): int {
            $cmp = strcmp((string)($b['tanggal_publish'] ?? ''), (string)($a['tanggal_publish'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int)($b['id_berita'] ?? 0) <=> (int)($a['id_berita'] ?? 0);
        });

        $total      = count($matched);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        return [
            'rows'        => array_slice($matched, $offset, $perPage),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
            'offset'      => $offset,
        ];
    }

    public function getRelatedPublikasi(int $excludeId, ?string $preferKategori = null, int $limit = 3): array
    {
        $userMap = $this->getUserMap();
        $rows    = $this->readTable('publikasi')['rows'];

        $sameCat = [];
        $others  = [];
        foreach ($rows as $row) {
            if ((int)($row['id_berita'] ?? 0) === $excludeId) {
                continue;
            }
            $row['penulis'] = $userMap[(int)($row['penulis_id'] ?? 0)] ?? 'Admin PAC';
            if ($preferKategori !== null && (string)($row['kategori'] ?? '') === $preferKategori) {
                $sameCat[] = $row;
            } else {
                $others[] = $row;
            }
        }

        $sorter = static function (array $a, array $b): int {
            $cmp = strcmp((string)($b['tanggal_publish'] ?? ''), (string)($a['tanggal_publish'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int)($b['id_berita'] ?? 0) <=> (int)($a['id_berita'] ?? 0);
        };
        usort($sameCat, $sorter);
        usort($others, $sorter);

        return array_slice(array_merge($sameCat, $others), 0, max(1, $limit));
    }

    public function findPublikasiBySlug(string $slug): ?array
    {
        $userMap = $this->getUserMap();
        foreach ($this->readTable('publikasi')['rows'] as $p) {
            if ((string)($p['slug'] ?? '') === $slug) {
                $p['penulis'] = $userMap[(int)($p['penulis_id'] ?? 0)] ?? 'Admin PAC';
                return $p;
            }
        }
        return null;
    }

    public function findPublikasiById(int $idBerita): ?array
    {
        foreach ($this->readTable('publikasi')['rows'] as $p) {
            if ((int)($p['id_berita'] ?? 0) === $idBerita) {
                return $p;
            }
        }
        return null;
    }

    public function insertPublikasi(array $payload): array
    {
        $res = $this->mutateTable('publikasi', static function (array &$data) use ($payload): array {
            $newId = $data['next_id']++;
            $row = [
                'id_berita'       => $newId,
                'judul'           => (string)$payload['judul'],
                'slug'            => (string)$payload['slug'],
                'isi_berita'      => (string)$payload['isi_berita'],
                'gambar'          => $payload['gambar'] !== null && $payload['gambar'] !== '' ? (string)$payload['gambar'] : null,
                'drive_file_id'   => !empty($payload['drive_file_id']) ? (string)$payload['drive_file_id'] : null,
                'drive_url'       => !empty($payload['drive_url']) ? (string)$payload['drive_url'] : null,
                'kategori'        => (string)$payload['kategori'],
                'penulis_id'      => (int)$payload['penulis_id'],
                'tanggal_publish' => date('Y-m-d H:i:s'),
            ];
            $data['rows'][] = $row;
            return ['save' => true, 'result' => ['ok' => true, 'id' => $newId]];
        });

        return is_array($res) ? $res : ['ok' => false, 'id' => null];
    }

    public function updatePublikasi(int $idBerita, array $payload): bool
    {
        $updated = $this->mutateTable('publikasi', static function (array &$data) use ($idBerita, $payload): array {
            foreach ($data['rows'] as &$p) {
                if ((int)($p['id_berita'] ?? 0) === $idBerita) {
                    $p['judul']      = (string)$payload['judul'];
                    $p['isi_berita'] = (string)$payload['isi_berita'];
                    $p['gambar']     = $payload['gambar'] !== null && $payload['gambar'] !== '' ? (string)$payload['gambar'] : null;
                    if (array_key_exists('drive_file_id', $payload)) {
                        $p['drive_file_id'] = !empty($payload['drive_file_id']) ? (string)$payload['drive_file_id'] : null;
                    }
                    if (array_key_exists('drive_url', $payload)) {
                        $p['drive_url'] = !empty($payload['drive_url']) ? (string)$payload['drive_url'] : null;
                    }
                    $p['kategori']   = (string)$payload['kategori'];
                    $p['updated_at'] = date('Y-m-d H:i:s');
                    return ['save' => true, 'result' => true];
                }
            }
            unset($p);
            return ['save' => false, 'result' => false];
        });

        return $updated === true;
    }

    public function deletePublikasi(int $idBerita): array
    {
        $res = $this->mutateTable('publikasi', static function (array &$data) use ($idBerita): array {
            foreach ($data['rows'] as $idx => $p) {
                if ((int)($p['id_berita'] ?? 0) === $idBerita) {
                    $gambar = $p['gambar'] ?? null;
                    array_splice($data['rows'], $idx, 1);
                    return ['save' => true, 'result' => ['deleted' => true, 'gambar' => $gambar]];
                }
            }
            return ['save' => false, 'result' => ['deleted' => false, 'gambar' => null]];
        });

        return is_array($res) ? $res : ['deleted' => false, 'gambar' => null];
    }

    // ==================== GALERI KEGIATAN MASA KE MASA ====================

    public function countGaleri(bool $onlySlideshow = false): int
    {
        $rows = $this->readTable('galeri')['rows'];
        if (!$onlySlideshow) {
            return count($rows);
        }
        $count = 0;
        foreach ($rows as $g) {
            if (!empty($g['tampil_slideshow'])) {
                $count++;
            }
        }
        return $count;
    }

    public function getGaleriYears(bool $onlySlideshow = false): array
    {
        $years = [];
        foreach ($this->readTable('galeri')['rows'] as $g) {
            if ($onlySlideshow && empty($g['tampil_slideshow'])) {
                continue;
            }
            $tahun = (int)($g['tahun'] ?? 0);
            if ($tahun > 0) {
                $years[$tahun] = $tahun;
            }
        }
        $list = array_values($years);
        rsort($list, SORT_NUMERIC);
        return $list;
    }

    private function sortGaleriRows(array &$rows, string $direction = 'desc'): void
    {
        $asc = strtolower($direction) === 'asc';
        usort($rows, static function (array $a, array $b) use ($asc): int {
            $tahunA = (int)($a['tahun'] ?? 0);
            $tahunB = (int)($b['tahun'] ?? 0);
            if ($tahunA !== $tahunB) {
                return $asc ? ($tahunA <=> $tahunB) : ($tahunB <=> $tahunA);
            }

            $tglA = (string)($a['tanggal_kegiatan'] ?? '');
            $tglB = (string)($b['tanggal_kegiatan'] ?? '');
            if ($tglA !== $tglB) {
                return $asc ? strcmp($tglA, $tglB) : strcmp($tglB, $tglA);
            }

            $idA = (int)($a['id_galeri'] ?? 0);
            $idB = (int)($b['id_galeri'] ?? 0);
            return $asc ? ($idA <=> $idB) : ($idB <=> $idA);
        });
    }

    public function getGaleriList(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $userMap        = $this->getUserMap();
        $filterTahun    = (int)($filters['tahun'] ?? 0);
        $filterKategori = trim((string)($filters['kategori'] ?? ''));
        $cari           = trim((string)($filters['cari'] ?? ''));
        $onlySlideshow  = !empty($filters['only_slideshow']);
        $direction      = (string)($filters['sort'] ?? 'desc');

        $matched = [];
        foreach ($this->readTable('galeri')['rows'] as $g) {
            if ($onlySlideshow && empty($g['tampil_slideshow'])) {
                continue;
            }
            if ($filterTahun > 0 && (int)($g['tahun'] ?? 0) !== $filterTahun) {
                continue;
            }
            if ($filterKategori !== '' && (string)($g['kategori'] ?? '') !== $filterKategori) {
                continue;
            }
            if ($cari !== '') {
                $hit = $this->strContainsInsensitive((string)($g['judul'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($g['keterangan'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($g['lokasi'] ?? ''), $cari)
                    || $this->strContainsInsensitive((string)($g['tahun'] ?? ''), $cari);
                if (!$hit) {
                    continue;
                }
            }

            $g['pengunggah'] = $userMap[(int)($g['diunggah_oleh'] ?? 0)] ?? 'Admin PAC';
            $matched[] = $g;
        }

        $this->sortGaleriRows($matched, $direction);

        $total      = count($matched);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        return [
            'rows'        => array_slice($matched, $offset, $perPage),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
            'offset'      => $offset,
        ];
    }

    public function getGaleriSlideshow(?int $tahun = null, int $limit = 40): array
    {
        $res = $this->getGaleriList([
            'tahun'          => $tahun ?? 0,
            'only_slideshow' => true,
            'sort'           => 'desc',
        ], 1, max(1, $limit));

        return $res['rows'];
    }

    public function getGaleriGroupedByYear(array $filters = []): array
    {
        $res = $this->getGaleriList($filters, 1, 10000);
        $grouped = [];
        foreach ($res['rows'] as $row) {
            $tahun = (int)($row['tahun'] ?? 0);
            if ($tahun <= 0) {
                $tahun = (int)date('Y');
            }
            if (!isset($grouped[$tahun])) {
                $grouped[$tahun] = [];
            }
            $grouped[$tahun][] = $row;
        }
        return $grouped;
    }

    public function findGaleriById(int $idGaleri): ?array
    {
        foreach ($this->readTable('galeri')['rows'] as $g) {
            if ((int)($g['id_galeri'] ?? 0) === $idGaleri) {
                return $g;
            }
        }
        return null;
    }

    public function insertGaleri(array $payload): array
    {
        $res = $this->mutateTable('galeri', static function (array &$data) use ($payload): array {
            $newId = $data['next_id']++;
            $tgl   = trim((string)($payload['tanggal_kegiatan'] ?? ''));
            $row   = [
                'id_galeri'        => $newId,
                'judul'            => (string)$payload['judul'],
                'tahun'            => (int)$payload['tahun'],
                'tanggal_kegiatan' => $tgl !== '' ? $tgl : null,
                'lokasi'           => trim((string)($payload['lokasi'] ?? '')),
                'kategori'         => (string)$payload['kategori'],
                'keterangan'       => trim((string)($payload['keterangan'] ?? '')),
                'gambar'           => (string)$payload['gambar'],
                'drive_file_id'    => !empty($payload['drive_file_id']) ? (string)$payload['drive_file_id'] : null,
                'drive_url'        => !empty($payload['drive_url']) ? (string)$payload['drive_url'] : null,
                'tampil_slideshow' => !empty($payload['tampil_slideshow']),
                'diunggah_oleh'    => (int)$payload['diunggah_oleh'],
                'created_at'       => date('Y-m-d H:i:s'),
            ];
            $data['rows'][] = $row;
            return ['save' => true, 'result' => ['ok' => true, 'id' => $newId]];
        });

        return is_array($res) ? $res : ['ok' => false, 'id' => null];
    }

    public function updateGaleri(int $idGaleri, array $payload): bool
    {
        $updated = $this->mutateTable('galeri', static function (array &$data) use ($idGaleri, $payload): array {
            foreach ($data['rows'] as &$g) {
                if ((int)($g['id_galeri'] ?? 0) === $idGaleri) {
                    $tgl = trim((string)($payload['tanggal_kegiatan'] ?? ''));
                    $g['judul']            = (string)$payload['judul'];
                    $g['tahun']            = (int)$payload['tahun'];
                    $g['tanggal_kegiatan'] = $tgl !== '' ? $tgl : null;
                    $g['lokasi']           = trim((string)($payload['lokasi'] ?? ''));
                    $g['kategori']         = (string)$payload['kategori'];
                    $g['keterangan']       = trim((string)($payload['keterangan'] ?? ''));
                    $g['gambar']           = (string)$payload['gambar'];
                    if (array_key_exists('drive_file_id', $payload)) {
                        $g['drive_file_id'] = !empty($payload['drive_file_id']) ? (string)$payload['drive_file_id'] : null;
                    }
                    if (array_key_exists('drive_url', $payload)) {
                        $g['drive_url'] = !empty($payload['drive_url']) ? (string)$payload['drive_url'] : null;
                    }
                    $g['tampil_slideshow'] = !empty($payload['tampil_slideshow']);
                    $g['updated_at']       = date('Y-m-d H:i:s');
                    return ['save' => true, 'result' => true];
                }
            }
            unset($g);
            return ['save' => false, 'result' => false];
        });

        return $updated === true;
    }

    public function toggleGaleriSlideshow(int $idGaleri): ?bool
    {
        $res = $this->mutateTable('galeri', static function (array &$data) use ($idGaleri): array {
            foreach ($data['rows'] as &$g) {
                if ((int)($g['id_galeri'] ?? 0) === $idGaleri) {
                    $newState = empty($g['tampil_slideshow']);
                    $g['tampil_slideshow'] = $newState;
                    $g['updated_at']       = date('Y-m-d H:i:s');
                    return ['save' => true, 'result' => $newState];
                }
            }
            unset($g);
            return ['save' => false, 'result' => null];
        });

        return is_bool($res) ? $res : null;
    }

    public function deleteGaleri(int $idGaleri): array
    {
        $res = $this->mutateTable('galeri', static function (array &$data) use ($idGaleri): array {
            foreach ($data['rows'] as $idx => $g) {
                if ((int)($g['id_galeri'] ?? 0) === $idGaleri) {
                    $gambar = $g['gambar'] ?? null;
                    array_splice($data['rows'], $idx, 1);
                    return ['save' => true, 'result' => ['deleted' => true, 'gambar' => $gambar]];
                }
            }
            return ['save' => false, 'result' => ['deleted' => false, 'gambar' => null]];
        });

        return is_array($res) ? $res : ['deleted' => false, 'gambar' => null];
    }

    public function updateGaleriDriveInfo(int $idGaleri, string $fileId, string $driveUrl): bool
    {
        $updated = $this->mutateTable('galeri', static function (array &$data) use ($idGaleri, $fileId, $driveUrl): array {
            foreach ($data['rows'] as &$g) {
                if ((int)($g['id_galeri'] ?? 0) === $idGaleri) {
                    $g['drive_file_id'] = $fileId;
                    $g['drive_url']     = $driveUrl;
                    $g['updated_at']    = date('Y-m-d H:i:s');
                    return ['save' => true, 'result' => true];
                }
            }
            unset($g);
            return ['save' => false, 'result' => false];
        });
        return $updated === true;
    }

    public function updatePublikasiDriveInfo(int $idBerita, string $fileId, string $driveUrl): bool
    {
        $updated = $this->mutateTable('publikasi', static function (array &$data) use ($idBerita, $fileId, $driveUrl): array {
            foreach ($data['rows'] as &$p) {
                if ((int)($p['id_berita'] ?? 0) === $idBerita) {
                    $p['drive_file_id'] = $fileId;
                    $p['drive_url']     = $driveUrl;
                    $p['updated_at']    = date('Y-m-d H:i:s');
                    return ['save' => true, 'result' => true];
                }
            }
            unset($p);
            return ['save' => false, 'result' => false];
        });
        return $updated === true;
    }

    public function getUnsyncedMedia(int $limit = 10): array
    {
        $pending = [];
        foreach ($this->readTable('galeri')['rows'] as $g) {
            if (!empty($g['gambar']) && empty($g['drive_file_id'])) {
                $pending[] = [
                    'type'      => 'galeri',
                    'id'        => (int)$g['id_galeri'],
                    'judul'     => (string)($g['judul'] ?? ''),
                    'gambar'    => basename((string)$g['gambar']),
                    'subfolder' => 'galeri/' . (int)($g['tahun'] ?? date('Y')),
                ];
            }
        }
        foreach ($this->readTable('publikasi')['rows'] as $p) {
            if (!empty($p['gambar']) && empty($p['drive_file_id'])) {
                $pending[] = [
                    'type'      => 'publikasi',
                    'id'        => (int)$p['id_berita'],
                    'judul'     => (string)($p['judul'] ?? ''),
                    'gambar'    => basename((string)$p['gambar']),
                    'subfolder' => 'publikasi',
                ];
            }
        }
        return [
            'total_pending' => count($pending),
            'items'         => array_slice($pending, 0, max(1, $limit)),
        ];
    }

    // ==================== PENGATURAN PENYIMPANAN & GOOGLE DRIVE ====================

    public function defaultSettings(): array
    {
        return [
            'compress_enabled'   => true,
            'compress_max_width' => 1400,
            'compress_quality'   => 82,
            'drive_enabled'      => false,
            'drive_webapp_url'   => '',
            'drive_secret_token' => '',
            'drive_folder_id'    => '',
            'updated_at'         => null,
        ];
    }

    public function getSettings(): array
    {
        $defaults = $this->defaultSettings();
        $rows     = $this->readTable('settings')['rows'];
        $stored   = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : [];
        return array_merge($defaults, $stored);
    }

    public function saveSettings(array $payload): bool
    {
        $defaults = $this->defaultSettings();
        $saved = $this->mutateTable('settings', static function (array &$data) use ($payload, $defaults): array {
            $current = isset($data['rows'][0]) && is_array($data['rows'][0])
                ? array_merge($defaults, $data['rows'][0])
                : $defaults;

            $maxW = max(600, min(2400, (int)($payload['compress_max_width'] ?? $current['compress_max_width'])));
            $qual = max(55, min(95, (int)($payload['compress_quality'] ?? $current['compress_quality'])));

            $next = [
                'compress_enabled'   => !empty($payload['compress_enabled']),
                'compress_max_width' => $maxW,
                'compress_quality'   => $qual,
                'drive_enabled'      => !empty($payload['drive_enabled']),
                'drive_webapp_url'   => trim((string)($payload['drive_webapp_url'] ?? '')),
                'drive_secret_token' => trim((string)($payload['drive_secret_token'] ?? '')),
                'drive_folder_id'    => trim((string)($payload['drive_folder_id'] ?? '')),
                'updated_at'         => date('Y-m-d H:i:s'),
            ];

            $data['rows'] = [$next];
            return ['save' => true, 'result' => true];
        });

        return $saved === true;
    }
}
